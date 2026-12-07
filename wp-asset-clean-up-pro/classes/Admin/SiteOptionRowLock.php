<?php
namespace WpAssetCleanUp\Admin;

/** Hold an InnoDB row on a separate connection while wpdb performs ordinary committed option writes. */
class SiteOptionRowLock
{
    private $writer;
    private $writerId;
    private $peer;
    private $peerId;
    private $savepoint;
    private $stoppedWriter = false;

    /**
     * @param \wpdb $writer
     * @return bool Whether a second connection can use this adapter's settings.
     */
    public static function supportsWriter($writer)
    {
        return get_class($writer) === 'wpdb' && $writer->dbh instanceof \mysqli;
    }

    /**
     * Only the stock mysqli adapter can be cloned with its original connection settings.
     * A custom router may use different credentials, sockets, TLS or primary selection.
     *
     * @param \wpdb $writer Pinned primary connection.
     *
     * @return self|false
     */
    public static function connect($writer)
    {
        if ( ! self::supportsWriter($writer) ) {
            return false;
        }

        $engine = $writer->get_var($writer->prepare(
            'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
            $writer->options
        ));
        if (strtolower((string)$engine) !== 'innodb') {
            return false;
        }

        $writerIdentity = self::identity($writer);
        if ( ! $writerIdentity ) {
            return false;
        }

        $peer = self::openPeer($writer);
        if ( ! $peer || ! ($peer->dbh instanceof \mysqli) ) {
            return false;
        }

        $guard           = new self();
        $guard->writer   = $writer;
        $guard->writerId = (string)$writer->dbh->thread_id;
        $guard->peer     = $peer;
        $guard->peerId   = (string)$peer->dbh->thread_id;
        if ($guard->writerId === $guard->peerId || self::identity($peer) !== $writerIdentity) {
            return false;
        }
        return $guard;
    }

    /**
     * Open a distinct session with stock wpdb's own connection settings.
     * The caller must additionally prove that it reached the same primary.
     *
     * @param \wpdb $writer
     *
     * @return \wpdb|false
     */
    public static function openPeer($writer)
    {
        if (get_class($writer) !== 'wpdb') {
            return false;
        }

        // A cloned wpdb must not free a result handle still referenced by the writer.
        $writer->flush();
        $peer        = clone $writer;
        $peer->dbh   = null;
        $peer->ready = false;
        if ( ! $peer->db_connect(false) || $peer->dbh === $writer->dbh ) {
            return false;
        }
        return $peer;
    }

    /**
     * Confirm a writable physical server and schema, independently on both sessions.
     * Refuse a proxy that cannot expose either server identity variable.
     *
     * @param \wpdb $connection
     *
     * @return array|false
     */
    private static function identity($connection)
    {
        $identity = $connection->get_row('SELECT DATABASE() AS db_name, CURRENT_USER() AS account, @@global.read_only AS read_only', ARRAY_A);
        if ( ! $identity || empty($identity['db_name']) || (string)$identity['read_only'] !== '0' ) {
            return false;
        }

        $server = $connection->get_row("SHOW GLOBAL VARIABLES WHERE Variable_name IN ('server_uuid', 'server_uid')", ARRAY_N);
        if ( ! $server || empty($server[1]) ) {
            return false;
        }
        $identity['server'] = $server;
        return $identity;
    }

    /**
     * The unique option_name serializes competing inserts on this private connection.
     * Rollback removes the uncommitted row on release or disconnect. A first-time
     * backend election on the writer can finish while this separate row is held.
     *
     * @param string $key Option row for this coordination domain.
     * @param int $timeout
     * @param bool $forUninstall Whether this caller will retire the election while holding the sentinel.
     *
     * @return bool
     */
    public function acquire($key, $timeout, $forUninstall = false)
    {
        $peer    = $this->peer;
        $timeout = max(1, (int)$timeout);
        if ( ! $this->query('SET SESSION innodb_lock_wait_timeout = ' . $timeout) || ! $this->query('START TRANSACTION') ) {
            return false;
        }

        $sql = $peer->prepare("INSERT INTO {$peer->options} (option_name, option_value, autoload) VALUES (%s, '', 'no')", $key . '_held');
        if ( ! $this->query($sql) || $peer->dbh->affected_rows !== 1 ) {
            return false;
        }

        // The election may have been retired while this worker waited for the sentinel.
        // Normal writers keep the election row until release, even if an uninstall peer disconnects.
        $sql    = $peer->prepare("SELECT option_id, option_value FROM {$peer->options} WHERE option_name = %s", $key);
        $result = $this->query($sql);
        if ( ! $result ) {
            return false;
        }
        $election = $result->fetch_row();
        $result->free();
        if ( ! $election || $election[1] !== 'row' ) {
            return false;
        }
        if ( ! $forUninstall ) {
            // Lock the primary-key record only. On MariaDB, locking the name index can also
            // block unrelated WordPress options inserted into an adjacent index gap.
            $sql    = $peer->prepare("SELECT option_name, option_value FROM {$peer->options} WHERE option_id = %d LOCK IN SHARE MODE", $election[0]);
            $result = $this->query($sql);
            if ( ! $result ) {
                return false;
            }
            $pinned = $result->fetch_row();
            $result->free();
            if ( ! $pinned || $pinned[0] !== $key || $pinned[1] !== 'row' ) {
                return false;
            }
        }

        // A savepoint after the insert proves both the original transaction
        // and connection still exist. Nothing else uses this private connection.
        $this->savepoint = 'wpacu_' . str_replace('-', '', wp_generate_uuid4());
        if ( ! $this->query('SAVEPOINT ' . $this->savepoint) || ! $this->isOwned() ) {
            return false;
        }
        add_filter('query', array($this, 'guardWriterQuery'), PHP_INT_MAX);
        return true;
    }

    /**
     * Check the independent coordinating transaction before each WordPress write.
     * A caller may not leave its changes in an uncommitted outer transaction.
     *
     * @param string $sql
     *
     * @return string
     */
    public function guardWriterQuery($sql)
    {
        if (preg_match('/^\s*(?:SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $sql)) {
            return $sql;
        }
        if ($this->stoppedWriter) {
            // WordPress can attempt further writes during its shutdown hooks.
            return '';
        }
        if ( ! $this->isOwned() || preg_match('/^\s*(?:START\s+TRANSACTION|BEGIN|SET\s+(?:SESSION\s+|@@(?:session\.)?)?autocommit\b)/i', $sql) ) {
            $this->stoppedWriter = true;
            PluginsManagerStorage::fail(__('The database could not keep the lock for this update. Reload the page and retry.', 'wp-asset-clean-up'));
            return '';
        }
        return $sql;
    }

    /**
     * Bypass wpdb's reconnect-and-replay on the private transaction.
     *
     * @param string $sql
     *
     * @return bool|\mysqli_result
     */
    private function query($sql)
    {
        try {
            if ( ! $this->peer || (string)$this->peer->dbh->thread_id !== $this->peerId ) {
                return false;
            }
            return @$this->peer->dbh->query($sql);
        } catch (\Exception $error) {
            return false;
        } catch (\Error $error) {
            // PHP 8 throws Error for a closed mysqli handle.
            return false;
        }
    }

    /**
     * @return bool
     */
    public function isOwned()
    {
        try {
            return $this->savepoint !== null && $this->writer->dbh instanceof \mysqli
                && (string)$this->writer->dbh->thread_id === $this->writerId
                && (bool)$this->query('ROLLBACK TO SAVEPOINT ' . $this->savepoint);
        } catch (\Error $error) {
            return false;
        }
    }

    /**
     * @return void
     */
    public function release()
    {
        if ($this->peer !== null) {
            remove_filter('query', array($this, 'guardWriterQuery'), PHP_INT_MAX);
            $this->query('ROLLBACK');
            $this->peer->close();
            $this->peer = null;
        }
    }

    /**
     * @return void
     */
    public function __destruct()
    {
        $this->release();
    }
}
