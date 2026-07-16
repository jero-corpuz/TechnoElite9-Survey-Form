<?php
/**
 * Elite 9 Database Helper
 * Manages the wp_elite9_submissions custom table.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_DB {

    /**
     * Returns the full table name (respects WP table prefix).
     */
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'elite9_submissions';
    }

    /**
     * Create (or upgrade) the custom submissions table.
     * Called on plugin activation and on version bump.
     */
    public static function create_table() {
        global $wpdb;

        $table      = self::table_name();
        $charset    = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id                BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id           BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            user_id           BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            target_role       VARCHAR(255)        NOT NULL DEFAULT '',
            target_department VARCHAR(255)        NOT NULL DEFAULT '',
            target_name       VARCHAR(255)        NOT NULL DEFAULT '',
            participant_role  VARCHAR(255)        NOT NULL DEFAULT '',
            score_data        LONGTEXT            NOT NULL,
            access_token      VARCHAR(64)         NOT NULL DEFAULT '',
            created_at        DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at        DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY user_id (user_id),
            KEY access_token (access_token(32))
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        // Store the DB version so we can run upgrades later
        update_option( 'e9_db_version', E9_VERSION );
    }

    /**
     * Run create_table if the stored DB version is behind the plugin version.
     * Hooked to `init` so it runs on every load (lightweight check).
     */
    public static function maybe_upgrade() {
        if ( get_option( 'e9_db_version' ) !== E9_VERSION ) {
            self::create_table();
        }
    }

    // -------------------------------------------------------------------------
    // Write methods
    // -------------------------------------------------------------------------

    /**
     * Insert a new submission row.
     *
     * @param array $data {
     *     @type int    $form_id
     *     @type int    $user_id
     *     @type string $target_role
     *     @type string $target_department
     *     @type string $target_name
     *     @type string $participant_role
     *     @type array  $score_data        Will be JSON-encoded.
     *     @type string $access_token
     * }
     * @return int|false  The new row ID on success, false on failure.
     */
    public static function insert( array $data ) {
        global $wpdb;

        $row = self::prepare_row( $data );

        $result = $wpdb->insert(
            self::table_name(),
            $row,
            self::format_string( $row )
        );

        if ( false === $result ) {
            return false;
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Update an existing submission row.
     *
     * @param int   $id   The row ID to update.
     * @param array $data Associative array of columns → values to update.
     * @return bool
     */
    public static function update( int $id, array $data ) {
        global $wpdb;

        $row = self::prepare_row( $data );

        $result = $wpdb->update(
            self::table_name(),
            $row,
            array( 'id' => $id ),
            self::format_string( $row ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Update only the user_id of a submission (used when a guest logs in).
     *
     * @param int $id      The row ID.
     * @param int $user_id The WordPress user ID to assign.
     * @return bool
     */
    public static function claim( int $id, int $user_id ) {
        global $wpdb;

        $result = $wpdb->update(
            self::table_name(),
            array( 'user_id' => $user_id ),
            array( 'id' => $id, 'user_id' => 0 ), // only claim unclaimed rows
            array( '%d' ),
            array( '%d', '%d' )
        );

        return false !== $result;
    }

    // -------------------------------------------------------------------------
    // Read methods
    // -------------------------------------------------------------------------

    /**
     * Fetch a single submission by its row ID.
     *
     * @param int $id
     * @return object|null  stdClass row with score_data decoded, or null.
     */
    public static function get_by_id( int $id ) {
        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table_name() . " WHERE id = %d LIMIT 1",
                $id
            )
        );

        return self::decode_row( $row );
    }

    /**
     * Fetch a single submission by its access token.
     *
     * @param string $token
     * @return object|null
     */
    public static function get_by_token( string $token ) {
        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table_name() . " WHERE access_token = %s LIMIT 1",
                $token
            )
        );

        return self::decode_row( $row );
    }

    /**
     * Fetch multiple submissions with optional filters.
     *
     * Supported $args keys:
     *   form_id        int
     *   user_id        int
     *   target_role    string
     *   ids            int[]  — allowlist of row IDs
     *   orderby        string — column name (default: created_at)
     *   order          string — ASC|DESC (default: DESC)
     *   limit          int    — 0 = no limit (default: 0)
     *
     * @param array $args
     * @return object[]  Array of stdClass rows with score_data decoded.
     */
    public static function get_submissions( array $args = array() ) {
        global $wpdb;

        $table  = self::table_name();
        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['form_id'] ) ) {
            $where[]  = 'form_id = %d';
            $values[] = intval( $args['form_id'] );
        }

        if ( ! empty( $args['form_ids'] ) && is_array( $args['form_ids'] ) ) {
            $fids = array_map( 'intval', $args['form_ids'] );
            $ph   = implode( ',', array_fill( 0, count( $fids ), '%d' ) );
            $where[] = "form_id IN ({$ph})";
            $values  = array_merge( $values, $fids );
        }

        if ( ! empty( $args['user_id'] ) ) {
            $where[]  = 'user_id = %d';
            $values[] = intval( $args['user_id'] );
        }

        if ( ! empty( $args['target_role'] ) ) {
            $where[]  = 'target_role = %s';
            $values[] = $args['target_role'];
        }

        if ( ! empty( $args['ids'] ) && is_array( $args['ids'] ) ) {
            $ids      = array_map( 'intval', $args['ids'] );
            $ph       = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
            $where[]  = "id IN ({$ph})";
            $values   = array_merge( $values, $ids );
        }

        $allowed_order_cols = array( 'id', 'form_id', 'user_id', 'target_role', 'participant_role', 'created_at', 'updated_at' );
        $orderby = isset( $args['orderby'] ) && in_array( $args['orderby'], $allowed_order_cols, true )
            ? $args['orderby'] : 'created_at';
        $order = isset( $args['order'] ) && strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        $limit_clause = '';
        if ( ! empty( $args['limit'] ) && intval( $args['limit'] ) > 0 ) {
            $limit_clause = 'LIMIT ' . intval( $args['limit'] );
        }

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} {$limit_clause}";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        $rows = $wpdb->get_results( $sql );

        return array_map( array( __CLASS__, 'decode_row' ), $rows ?: array() );
    }

    /**
     * Count submissions matching optional filters.
     * Accepts same $args as get_submissions() but returns an int count.
     *
     * @param array $args
     * @return int
     */
    public static function count_submissions( array $args = array() ) {
        global $wpdb;

        $table  = self::table_name();
        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['form_id'] ) ) {
            $where[]  = 'form_id = %d';
            $values[] = intval( $args['form_id'] );
        }

        if ( ! empty( $args['form_ids'] ) && is_array( $args['form_ids'] ) ) {
            $fids = array_map( 'intval', $args['form_ids'] );
            $ph   = implode( ',', array_fill( 0, count( $fids ), '%d' ) );
            $where[] = "form_id IN ({$ph})";
            $values  = array_merge( $values, $fids );
        }

        if ( ! empty( $args['user_id'] ) ) {
            $where[]  = 'user_id = %d';
            $values[] = intval( $args['user_id'] );
        }

        if ( ! empty( $args['target_role'] ) ) {
            $where[]  = 'target_role = %s';
            $values[] = $args['target_role'];
        }

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        return (int) $wpdb->get_var( $sql );
    }

    /**
     * Get distinct target_role values, optionally scoped to a form.
     *
     * @param int $form_id  0 = all forms
     * @return string[]
     */
    public static function get_distinct_target_roles( int $form_id = 0 ) {
        global $wpdb;

        $table = self::table_name();

        if ( $form_id > 0 ) {
            $roles = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT DISTINCT target_role FROM {$table} WHERE form_id = %d AND target_role != '' ORDER BY target_role ASC",
                    $form_id
                )
            );
        } else {
            $roles = $wpdb->get_col(
                "SELECT DISTINCT target_role FROM {$table} WHERE target_role != '' ORDER BY target_role ASC"
            );
        }

        return $roles ?: array();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Normalise a data array into DB-ready values, JSON-encoding score_data.
     */
    private static function prepare_row( array $data ) {
        $row = array();

        $int_fields = array( 'form_id', 'user_id' );
        foreach ( $int_fields as $f ) {
            if ( isset( $data[ $f ] ) ) {
                $row[ $f ] = intval( $data[ $f ] );
            }
        }

        $str_fields = array( 'target_role', 'target_department', 'target_name', 'participant_role', 'access_token' );
        foreach ( $str_fields as $f ) {
            if ( isset( $data[ $f ] ) ) {
                $row[ $f ] = (string) $data[ $f ];
            }
        }

        if ( isset( $data['score_data'] ) ) {
            $row['score_data'] = is_array( $data['score_data'] )
                ? wp_json_encode( $data['score_data'] )
                : (string) $data['score_data'];
        }

        return $row;
    }

    /**
     * Build a wpdb format-string array matching the keys of $row.
     */
    private static function format_string( array $row ) {
        $int_fields = array( 'form_id', 'user_id' );
        $formats    = array();

        foreach ( array_keys( $row ) as $key ) {
            $formats[] = in_array( $key, $int_fields, true ) ? '%d' : '%s';
        }

        return $formats;
    }

    /**
     * Decode the JSON score_data field on a stdClass row.
     *
     * @param object|null $row
     * @return object|null
     */
    private static function decode_row( $row ) {
        if ( ! $row ) {
            return null;
        }

        if ( isset( $row->score_data ) && is_string( $row->score_data ) ) {
            $decoded = json_decode( $row->score_data, true );
            $row->score_data = is_array( $decoded ) ? $decoded : array();
        }

        // Cast numeric IDs to int for consistency
        foreach ( array( 'id', 'form_id', 'user_id' ) as $f ) {
            if ( isset( $row->$f ) ) {
                $row->$f = (int) $row->$f;
            }
        }

        return $row;
    }
}
