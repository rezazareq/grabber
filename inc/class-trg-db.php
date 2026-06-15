<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class TRG_DB {
    
    public static function install() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $table_episodes = $wpdb->prefix . 'trg_episodes';
        $table_links = $wpdb->prefix . 'trg_links';
        
        $sql = "CREATE TABLE $table_episodes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            term_id bigint(20) unsigned DEFAULT NULL,
            season_number int(10) unsigned NOT NULL,
            episode_number int(10) unsigned NOT NULL,
            is_special tinyint(1) NOT NULL DEFAULT 0,
            name varchar(255) DEFAULT NULL,
            air_date date DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY post_season_episode (post_id, season_number, episode_number),
            KEY term_id (term_id),
            KEY post_special (post_id, is_special)
        ) $charset_collate;
        
        CREATE TABLE $table_links (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            object_id bigint(20) unsigned NOT NULL,
            object_type enum('post', 'episode') NOT NULL DEFAULT 'post',
            position int(10) unsigned NOT NULL DEFAULT 0,
            type tinyint(3) unsigned NOT NULL DEFAULT 1,
            server_id bigint(20) unsigned DEFAULT NULL,
            lang_id bigint(20) unsigned DEFAULT NULL,
            quality_id bigint(20) unsigned DEFAULT NULL,
            url text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY object_type_pos (object_id, object_type, position)
        ) $charset_collate;";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
        
        update_option( 'trg_db_version', '1.0.1' );
    }

    public static function check_update() {
        $db_version = get_option( 'trg_db_version' );
        if ( '1.0.1' !== $db_version ) {
            // Run migration from 1.0.0 → 1.0.1: upgrade non-unique index to UNIQUE KEY.
            if ( '1.0.0' === $db_version ) {
                self::migrate_to_1_0_1();
            }
            self::install();
        }
    }

    /**
     * Migration: promote the composite key on trg_episodes to a UNIQUE KEY.
     * dbDelta() cannot alter existing indexes, so we do it manually.
     */
    private static function migrate_to_1_0_1() {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        // Drop old non-unique key if it exists, then re-create as UNIQUE.
        $wpdb->query( "ALTER TABLE `$table` DROP INDEX IF EXISTS `post_season_episode`" );
        $wpdb->query( "ALTER TABLE `$table` ADD UNIQUE KEY `post_season_episode` (`post_id`, `season_number`, `episode_number`)" );
    }

    // CRUD Episodes

    public static function upsert_episode( array $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';

        $post_id        = absint( $data['post_id'] ?? 0 );
        $season_number  = absint( $data['season_number'] ?? 0 );
        $episode_number = absint( $data['episode_number'] ?? 0 );

        if ( ! $post_id ) return 0;

        $row = [
            'post_id'        => $post_id,
            'term_id'        => ! empty( $data['term_id'] )    ? absint( $data['term_id'] )               : null,
            'season_number'  => $season_number,
            'episode_number' => $episode_number,
            'is_special'     => ! empty( $data['is_special'] ) ? 1                                        : 0,
            'name'           => ! empty( $data['name'] )       ? sanitize_text_field( $data['name'] )     : null,
            'air_date'       => ! empty( $data['air_date'] )   ? sanitize_text_field( $data['air_date'] ) : null,
        ];
        $format = [ '%d', '%d', '%d', '%d', '%d', '%s', '%s' ];

        /*
         * Attempt an atomic INSERT first.
         * The UNIQUE KEY (post_id, season_number, episode_number) guarantees that a
         * returning false here means exactly one duplicate row exists — no race window.
         */
        $inserted = $wpdb->insert( $table, $row, $format );

        if ( false !== $inserted ) {
            // Brand-new episode row.
            return (int) $wpdb->insert_id;
        }

        /*
         * Duplicate detected. Fetch the existing ID and update mutable fields only.
         * Safe because the UNIQUE KEY ensures exactly one match.
         */
        $existing_id = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM `$table` WHERE post_id = %d AND season_number = %d AND episode_number = %d LIMIT 1",
            $post_id, $season_number, $episode_number
        ) );

        if ( $existing_id ) {
            $wpdb->update(
                $table,
                [
                    'term_id'    => $row['term_id'],
                    'is_special' => $row['is_special'],
                    'name'       => $row['name'],
                    'air_date'   => $row['air_date'],
                ],
                [ 'id' => $existing_id ],
                [ '%d', '%d', '%s', '%s' ],
                [ '%d' ]
            );
        }

        return $existing_id;
    }

    public static function delete_episode_by_term( $term_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        $wpdb->delete( $table, [ 'term_id' => $term_id ], [ '%d' ] );
    }

    public static function get_episode_by_term( $term_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE term_id = %d", $term_id ) );
    }

    public static function get_episodes( $post_id, $season = null, $special = false ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        
        $sql = "SELECT term_id, name, season_number, episode_number, is_special, air_date FROM $table WHERE post_id = %d";
        $args = [ $post_id ];
        
        if ( $special ) {
            $sql .= " AND is_special = 1";
        } elseif ( $season !== null ) {
            $sql .= " AND season_number = %d AND is_special = 0";
            $args[] = $season;
        }
        
        $sql .= " ORDER BY episode_number ASC";
        
        $res = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
        return is_array($res) ? $res : [];
    }

    public static function get_seasons( $post_id, $season = null ) {
        global $wpdb;
        
        $sql = "
            SELECT t.term_id, t.name, CAST(tm.meta_value AS SIGNED) as season_number 
            FROM {$wpdb->terms} t
            INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
            LEFT JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id AND tm.meta_key = 'season_number'
            WHERE tr.object_id = %d AND tt.taxonomy = 'seasons'
        ";
        
        $args = [ $post_id ];
        
        if ( $season !== null ) {
            $sql .= " AND tm.meta_value = %d";
            $args[] = $season;
        }
        
        $sql .= " ORDER BY season_number ASC";
        
        $res = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
        return is_array($res) ? $res : [];
    }

    public static function count_episodes( $post_id, $season = null ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        
        $sql = "SELECT COUNT(*) FROM $table WHERE post_id = %d";
        $args = [ $post_id ];
        
        if ( $season !== null ) {
            $sql .= " AND season_number = %d";
            $args[] = $season;
        }
        
        return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
    }

    public static function count_seasons( $post_id ) {
        global $wpdb;
        $sql = "
            SELECT COUNT(t.term_id) 
            FROM {$wpdb->terms} t
            INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
            WHERE tr.object_id = %d AND tt.taxonomy = 'seasons'
        ";
        return (int) $wpdb->get_var( $wpdb->prepare( $sql, $post_id ) );
    }

    // CRUD Links

    public static function get_links( $object_id, $object_type ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_links';
        
        $res = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE object_id = %d AND object_type = %s ORDER BY position ASC",
            $object_id, $object_type
        ), ARRAY_A );
        return is_array($res) ? $res : [];
    }

    public static function replace_links( $object_id, $object_type, array $links ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_links';
        
        self::delete_links( $object_id, $object_type );
        
        if ( empty( $links ) ) return;
        
        $values = [];
        $placeholders = [];
        $position = 0;
        
        foreach ( $links as $link ) {
            $p_server = !empty( $link['server_id'] ) ? absint( $link['server_id'] ) : 'NULL';
            $p_lang = !empty( $link['lang_id'] ) ? absint( $link['lang_id'] ) : 'NULL';
            $p_quality = !empty( $link['quality_id'] ) ? absint( $link['quality_id'] ) : 'NULL';
            
            $values[] = $object_id;
            $values[] = $object_type;
            $values[] = $position++;
            $values[] = absint( $link['type'] ?? 1 );
            $values[] = $link['url'] ?? '';
            
            $placeholders[] = "(%d, %s, %d, %d, {$p_server}, {$p_lang}, {$p_quality}, %s)";
        }
        
        $sql = "INSERT INTO $table (object_id, object_type, position, type, server_id, lang_id, quality_id, url) VALUES " . implode( ', ', $placeholders );
        $wpdb->query( $wpdb->prepare( $sql, $values ) );
    }

    public static function delete_links( $object_id, $object_type ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_links';
        $wpdb->delete( $table, [ 'object_id' => $object_id, 'object_type' => $object_type ], [ '%d', '%s' ] );
    }

}
