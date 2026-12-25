<?php
/**
 * Data storage on private custom post types.
 *
 * Every record (project, message, file, task, activity entry) is a
 * non-public post. Records are returned as plain objects that use the same
 * field names as the plugin's earlier table columns.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Custom post type storage.
 */
class Foyerly_Store {

	/**
	 * Prefix for post meta keys.
	 */
	const META = '_foyerly_';

	/**
	 * Record types: post type, columns kept in post fields, columns kept in meta.
	 *
	 * @return array
	 */
	private static function specs() {
		return array(
			'project'  => array(
				'cpt'  => 'foyerly_project',
				'post' => array(
					'title'       => 'post_title',
					'description' => 'post_content',
				),
				'meta' => array( 'client_id', 'status', 'progress', 'start_date', 'due_date', 'milestones' ),
			),
			'message'  => array(
				'cpt'  => 'foyerly_message',
				'post' => array(
					'project_id' => 'post_parent',
					'user_id'    => 'post_author',
					'body'       => 'post_content',
				),
				'meta' => array(),
			),
			'file'     => array(
				'cpt'  => 'foyerly_file',
				'post' => array(
					'project_id' => 'post_parent',
					'user_id'    => 'post_author',
					'name'       => 'post_title',
				),
				'meta' => array( 'stored_name', 'size', 'mime' ),
			),
			'task'     => array(
				'cpt'  => 'foyerly_task',
				'post' => array(
					'project_id' => 'post_parent',
					'title'      => 'post_title',
				),
				'meta' => array( 'assignee', 'due_date', 'status', 'completed_at' ),
			),
			'activity' => array(
				'cpt'  => 'foyerly_activity',
				'post' => array(
					'project_id' => 'post_parent',
					'user_id'    => 'post_author',
					'text'       => 'post_content',
				),
				'meta' => array( 'type' ),
			),
		);
	}

	/**
	 * Register the post types. They are private: no admin screens, no front end, no REST, no export.
	 *
	 * @return void
	 */
	public static function register() {
		foreach ( self::specs() as $type => $spec ) {
			register_post_type( // phpcs:ignore WordPress.NamingConventions.ValidPostTypeSlug.NotStringLiteral -- slugs are fixed in specs().
				$spec['cpt'],
				array(
					'labels'              => array( 'name' => 'Mhr Foyerly ' . $type ),
					'public'              => false,
					'publicly_queryable'  => false,
					'show_ui'             => false,
					'show_in_menu'        => false,
					'show_in_nav_menus'   => false,
					'show_in_admin_bar'   => false,
					'show_in_rest'        => false,
					'exclude_from_search' => true,
					'has_archive'         => false,
					'rewrite'             => false,
					'query_var'           => false,
					'can_export'          => false,
					'delete_with_user'    => false,
					'supports'            => array( 'title', 'editor', 'author' ),
				)
			);
		}
	}

	/**
	 * Post type slugs, for cleanup.
	 *
	 * @return array
	 */
	public static function post_types() {
		return wp_list_pluck( self::specs(), 'cpt' );
	}

	/**
	 * Specification for a type.
	 *
	 * @param string $type Record type.
	 * @return array
	 */
	private static function spec( $type ) {
		$specs = self::specs();
		return $specs[ $type ];
	}

	/**
	 * Turn a post into a row object.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $type Record type.
	 * @return object
	 */
	private static function hydrate( $post, $type ) {
		$spec = self::spec( $type );
		$row  = new stdClass();

		$row->id         = (int) $post->ID;
		$created         = ( '0000-00-00 00:00:00' !== $post->post_date_gmt ) ? $post->post_date_gmt : $post->post_date;
		$row->created_at = $created;
		$row->updated_at = ( '0000-00-00 00:00:00' !== $post->post_modified_gmt ) ? $post->post_modified_gmt : $post->post_modified;

		foreach ( $spec['post'] as $column => $field ) {
			$row->$column = $post->$field;
			if ( in_array( $field, array( 'post_parent', 'post_author' ), true ) ) {
				$row->$column = (int) $post->$field;
			}
		}
		$meta = get_post_meta( $post->ID );
		foreach ( $spec['meta'] as $column ) {
			$key          = self::META . $column;
			$row->$column = ( isset( $meta[ $key ][0] ) ) ? $meta[ $key ][0] : null;
		}
		return $row;
	}

	/**
	 * Fetch one record.
	 *
	 * @param string $type Record type.
	 * @param int    $id   Post ID.
	 * @return object|null Null when it does not exist or is another kind of post.
	 */
	public static function get( $type, $id ) {
		$id = (int) $id;
		if ( $id < 1 ) {
			return null;
		}
		$post = get_post( $id );
		if ( ! $post || self::spec( $type )['cpt'] !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		return self::hydrate( $post, $type );
	}

	/**
	 * Build query arguments.
	 *
	 * @param string $type Record type.
	 * @param array  $args project_id, project_ids, user_id, search, limit, order, orderby, meta.
	 * @return array|null Null when the filters cannot match anything.
	 */
	private static function query_args( $type, $args ) {
		$query = array(
			'post_type'              => self::spec( $type )['cpt'],
			'post_status'            => 'publish',
			'posts_per_page'         => isset( $args['limit'] ) ? (int) $args['limit'] : 2000,
			'orderby'                => isset( $args['orderby'] ) ? $args['orderby'] : 'ID',
			'order'                  => isset( $args['order'] ) ? $args['order'] : 'DESC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		);
		if ( isset( $args['project_id'] ) ) {
			$query['post_parent'] = (int) $args['project_id'];
		}
		if ( isset( $args['project_ids'] ) ) {
			if ( empty( $args['project_ids'] ) ) {
				return null;
			}
			$query['post_parent__in'] = array_map( 'intval', (array) $args['project_ids'] );
		}
		if ( ! empty( $args['user_id'] ) ) {
			$query['author'] = (int) $args['user_id'];
		}
		if ( ! empty( $args['search'] ) ) {
			$query['s'] = $args['search'];
		}
		if ( ! empty( $args['meta'] ) ) {
			$meta_query = array( 'relation' => 'AND' );
			foreach ( $args['meta'] as $clause ) {
				$item = array(
					'key'     => self::META . $clause[0],
					'value'   => $clause[1],
					'compare' => isset( $clause[2] ) ? $clause[2] : '=',
				);
				if ( isset( $clause[3] ) ) {
					$item['type'] = $clause[3];
				}
				$meta_query[] = $item;
			}
			$query['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		return $query;
	}

	/**
	 * Find records.
	 *
	 * @param string $type Record type.
	 * @param array  $args Filters, see query_args().
	 * @return array Row objects.
	 */
	public static function find( $type, $args = array() ) {
		$query = self::query_args( $type, $args );
		if ( null === $query ) {
			return array();
		}
		$rows = array();
		foreach ( get_posts( $query ) as $post ) {
			$rows[] = self::hydrate( $post, $type );
		}
		return $rows;
	}

	/**
	 * Find record IDs only.
	 *
	 * @param string $type Record type.
	 * @param array  $args Filters.
	 * @return int[]
	 */
	public static function ids( $type, $args = array() ) {
		$query = self::query_args( $type, $args );
		if ( null === $query ) {
			return array();
		}
		$query['fields']                 = 'ids';
		$query['update_post_meta_cache'] = false;
		return array_map( 'intval', get_posts( $query ) );
	}

	/**
	 * Count records.
	 *
	 * @param string $type Record type.
	 * @param array  $args Filters.
	 * @return int
	 */
	public static function count( $type, $args = array() ) {
		$args['limit'] = 1;
		$query         = self::query_args( $type, $args );
		if ( null === $query ) {
			return 0;
		}
		$query['fields']                 = 'ids';
		$query['no_found_rows']          = false;
		$query['update_post_meta_cache'] = false;
		$result                          = new WP_Query( $query );
		return (int) $result->found_posts;
	}

	/**
	 * Insert a record.
	 *
	 * @param string $type   Record type.
	 * @param array  $fields Column values.
	 * @return int New ID, 0 on failure.
	 */
	public static function insert( $type, $fields ) {
		$spec = self::spec( $type );
		$post = array(
			'post_type'   => $spec['cpt'],
			'post_status' => 'publish',
		);
		foreach ( $spec['post'] as $column => $field ) {
			if ( isset( $fields[ $column ] ) ) {
				$post[ $field ] = $fields[ $column ];
			}
		}
		if ( ! empty( $fields['created_at'] ) ) {
			$post['post_date_gmt'] = $fields['created_at'];
			$post['post_date']     = get_date_from_gmt( $fields['created_at'] );
		}

		$id = self::write( $post, false );
		if ( ! $id ) {
			return 0;
		}
		foreach ( $spec['meta'] as $column ) {
			if ( isset( $fields[ $column ] ) && null !== $fields[ $column ] ) {
				update_post_meta( $id, self::META . $column, wp_slash( (string) $fields[ $column ] ) );
			}
		}
		return $id;
	}

	/**
	 * Update a record.
	 *
	 * @param string $type   Record type.
	 * @param int    $id     Post ID.
	 * @param array  $fields Column values to change. Passing updated_at refreshes the modified time.
	 * @return void
	 */
	public static function update( $type, $id, $fields ) {
		$spec = self::spec( $type );
		$post = array( 'ID' => (int) $id );
		foreach ( $spec['post'] as $column => $field ) {
			if ( array_key_exists( $column, $fields ) ) {
				$post[ $field ] = $fields[ $column ];
			}
		}
		self::write( $post, true );
		foreach ( $spec['meta'] as $column ) {
			if ( ! array_key_exists( $column, $fields ) ) {
				continue;
			}
			if ( null === $fields[ $column ] ) {
				delete_post_meta( $id, self::META . $column );
			} else {
				update_post_meta( $id, self::META . $column, wp_slash( (string) $fields[ $column ] ) );
			}
		}
	}

	/**
	 * Save a post without WordPress rewriting the text (no HTML filtering, no slashes).
	 *
	 * @param array $post   Post data.
	 * @param bool  $update Whether this is an update.
	 * @return int
	 */
	private static function write( $post, $update ) {
		$had_kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $had_kses ) {
			kses_remove_filters();
		}
		$post = wp_slash( $post );
		$id   = $update ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
		if ( $had_kses ) {
			kses_init_filters();
		}
		return ( $id && ! is_wp_error( $id ) ) ? (int) $id : 0;
	}

	/**
	 * Delete a record permanently.
	 *
	 * @param int $id Post ID.
	 * @return void
	 */
	public static function delete( $id ) {
		wp_delete_post( (int) $id, true );
	}

	/**
	 * Delete a record only if it is of the expected type.
	 *
	 * @param string $type Record type.
	 * @param int    $id   Post ID.
	 * @return bool Whether something was deleted.
	 */
	public static function remove( $type, $id ) {
		if ( ! self::get( $type, $id ) ) {
			return false;
		}
		self::delete( $id );
		return true;
	}

	/**
	 * Delete every record of a type that belongs to a project.
	 *
	 * @param string $type       Record type.
	 * @param int    $project_id Project ID.
	 * @return void
	 */
	public static function delete_for_project( $type, $project_id ) {
		foreach ( self::ids( $type, array( 'project_id' => (int) $project_id ) ) as $id ) {
			self::delete( $id );
		}
	}

	/**
	 * Per-project counts for files and tasks, loaded in a few queries.
	 *
	 * @param int[] $project_ids Project IDs.
	 * @return array Keyed by project ID.
	 */
	public static function tally( $project_ids ) {
		$project_ids = array_map( 'intval', (array) $project_ids );
		$out         = array();
		foreach ( $project_ids as $pid ) {
			$out[ $pid ] = array(
				'files'             => 0,
				'open_tasks'        => 0,
				'open_client_tasks' => 0,
			);
		}
		if ( ! $project_ids ) {
			return $out;
		}
		foreach ( array( 'file', 'task' ) as $type ) {
			foreach ( self::find( $type, array( 'project_ids' => $project_ids ) ) as $row ) {
				$pid = (int) $row->project_id;
				if ( ! isset( $out[ $pid ] ) ) {
					continue;
				}
				if ( 'file' === $type ) {
					++$out[ $pid ]['files'];
				} elseif ( 'task' === $type && 'open' === $row->status ) {
					++$out[ $pid ]['open_tasks'];
					if ( 'client' === $row->assignee ) {
						++$out[ $pid ]['open_client_tasks'];
					}
				}
			}
		}
		return $out;
	}
}
