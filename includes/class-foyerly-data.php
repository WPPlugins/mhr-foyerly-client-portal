<?php
/**
 * Data access layer.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Database helpers for projects, messages, files, tasks, activity and clients.
 */
class Foyerly_Data {

	/**
	 * Per-project counts loaded for a list, so each card does not query on its own.
	 *
	 * @var array|null
	 */
	private static $tally = null;

	/**
	 * Current GMT time in MySQL format.
	 *
	 * @return string
	 */
	public static function now() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * MySQL GMT string to unix timestamp.
	 *
	 * @param string $value Date.
	 * @return int
	 */
	public static function ts( $value ) {
		return $value ? (int) strtotime( $value . ' UTC' ) : 0;
	}

	/**
	 * Is the user a team member?
	 *
	 * @param int $user_id User ID, 0 for current user.
	 * @return bool
	 */
	public static function is_staff( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		return $user_id && user_can( $user_id, 'manage_foyerly' );
	}

	/**
	 * Is the user a portal client?
	 *
	 * @param int $user_id User ID, 0 for current user.
	 * @return bool
	 */
	public static function is_client( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$user    = $user_id ? get_userdata( $user_id ) : false;
		return $user && in_array( 'foyerly_client', (array) $user->roles, true );
	}

	/**
	 * Is this user a client account the plugin may manage?
	 *
	 * True only for accounts whose single role is the client role. Accounts
	 * that also hold any other role (administrator, editor, shop manager and
	 * so on) or any capability beyond the client role's own are never managed by client managers.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_managed_client( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user || array( 'foyerly_client' ) !== array_values( (array) $user->roles ) ) {
			return false;
		}
		if ( is_multisite() && is_super_admin( $user->ID ) ) {
			return false;
		}
		// Allowlist: the account may hold nothing beyond what the client role grants.
		$allowed = array( 'read', 'foyerly_access', 'foyerly_client' );
		foreach ( (array) $user->allcaps as $cap => $granted ) {
			if ( $granted && ! in_array( $cap, $allowed, true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Project statuses.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'planning'  => __( 'Planning', 'mhr-foyerly-client-portal' ),
			'active'    => __( 'In progress', 'mhr-foyerly-client-portal' ),
			'review'    => __( 'In review', 'mhr-foyerly-client-portal' ),
			'on_hold'   => __( 'On hold', 'mhr-foyerly-client-portal' ),
			'completed' => __( 'Completed', 'mhr-foyerly-client-portal' ),
		);
	}

	/**
	 * Compact user card for the interface.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	public static function user_card( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return array(
				'id'     => 0,
				'name'   => __( 'Former user', 'mhr-foyerly-client-portal' ),
				'avatar' => '',
				'staff'  => false,
			);
		}
		return array(
			'id'     => (int) $user->ID,
			'name'   => $user->display_name,
			'avatar' => self::avatar_url( $user->ID ),
			'staff'  => self::is_staff( $user->ID ),
		);
	}

	/* ---------------------------------------------------------------- Projects */

	/**
	 * Get a raw project row.
	 *
	 * @param int $id Project ID.
	 * @return object|null
	 */
	public static function get_project_row( $id ) {
		return Foyerly_Store::get( 'project', $id );
	}

	/**
	 * Profile picture URL. Pictures are only requested when the site owner turns them on,
	 * because the default WordPress avatar service is a third party.
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	public static function avatar_url( $user_id ) {
		if ( ! Foyerly_Settings::get( 'use_avatars' ) ) {
			return '';
		}
		$url = get_avatar_url( (int) $user_id, array( 'size' => 96 ) );
		return $url ? $url : '';
	}

	/**
	 * Can this user see the project?
	 *
	 * @param object|int $project Project row or ID.
	 * @param int        $user_id User ID, 0 for current user.
	 * @return object|false The row on success.
	 */
	public static function can_access( $project, $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		if ( is_numeric( $project ) ) {
			$project = self::get_project_row( (int) $project );
		}
		if ( ! $project || ! $user_id ) {
			return false;
		}
		if ( self::is_staff( $user_id ) || (int) $project->client_id === $user_id ) {
			return $project;
		}
		return false;
	}

	/**
	 * Turn a row into the public shape.
	 *
	 * @param object $row Project row.
	 * @return array
	 */
	public static function serialize_project( $row ) {
		$pid        = (int) $row->id;
		$milestones = self::decode_milestones( $row->milestones );
		$progress   = (int) $row->progress;
		if ( $milestones ) {
			$done     = count(
				array_filter(
					$milestones,
					static function ( $m ) {
						return ! empty( $m['done'] );
					}
				)
			);
			$progress = (int) round( $done / count( $milestones ) * 100 );
		}
		if ( 'completed' === $row->status ) {
			$progress = 100;
		}

		$tally  = isset( self::$tally[ $pid ] ) ? self::$tally[ $pid ] : Foyerly_Store::tally( array( $pid ) )[ $pid ];
		$counts = array_merge(
			$tally,
			array( 'messages' => Foyerly_Store::count( 'message', array( 'project_id' => $pid ) ) )
		);

		return array(
			'id'              => $pid,
			'title'           => $row->title,
			'description'     => (string) $row->description,
			'client'          => self::user_card( $row->client_id ),
			'client_id'       => (int) $row->client_id,
			'status'          => $row->status,
			'status_label'    => isset( self::statuses()[ $row->status ] ) ? self::statuses()[ $row->status ] : $row->status,
			'progress'        => $progress,
			'manual_progress' => (int) $row->progress,
			'start_date'      => (string) $row->start_date,
			'due_date'        => (string) $row->due_date,
			'milestones'      => $milestones,
			'counts'          => $counts,
			'created'         => self::ts( $row->created_at ),
			'updated'         => self::ts( $row->updated_at ),
		);
	}

	/**
	 * Decode the stored milestones.
	 *
	 * @param string $json JSON.
	 * @return array
	 */
	public static function decode_milestones( $json ) {
		$list = $json ? json_decode( $json, true ) : array();
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $m ) {
			if ( ! is_array( $m ) || empty( $m['title'] ) ) {
				continue;
			}
			$out[] = array(
				'id'    => isset( $m['id'] ) ? (string) $m['id'] : substr( md5( $m['title'] ), 0, 8 ),
				'title' => (string) $m['title'],
				'due'   => isset( $m['due'] ) ? (string) $m['due'] : '',
				'done'  => ! empty( $m['done'] ),
			);
		}
		return $out;
	}

	/**
	 * Sanitise milestones sent by the browser.
	 *
	 * @param mixed $input Raw milestones.
	 * @return string JSON.
	 */
	public static function encode_milestones( $input ) {
		$out = array();
		if ( is_array( $input ) ) {
			foreach ( array_slice( $input, 0, 40 ) as $m ) {
				if ( ! is_array( $m ) || empty( $m['title'] ) ) {
					continue;
				}
				$out[] = array(
					'id'    => ! empty( $m['id'] ) ? sanitize_key( $m['id'] ) : substr( md5( uniqid( '', true ) ), 0, 8 ),
					'title' => sanitize_text_field( $m['title'] ),
					'due'   => self::clean_date( isset( $m['due'] ) ? $m['due'] : '' ),
					'done'  => ! empty( $m['done'] ) ? 1 : 0,
				);
			}
		}
		return wp_json_encode( $out );
	}

	/**
	 * Validate a Y-m-d date.
	 *
	 * @param string $date Date.
	 * @return string Date or empty string.
	 */
	public static function clean_date( $date ) {
		$date = is_string( $date ) ? trim( $date ) : '';
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) ) {
			return $date;
		}
		return '';
	}

	/**
	 * List projects visible to a user.
	 *
	 * @param int   $user_id User.
	 * @param array $args    Filters: client_id, status, search.
	 * @return array
	 */
	public static function list_projects( $user_id, $args = array() ) {
		$query = array(
			'limit'   => 200,
			'orderby' => array(
				'modified' => 'DESC',
				'ID'       => 'DESC',
			),
			'meta'    => array(),
		);
		if ( ! self::is_staff( $user_id ) ) {
			$query['meta'][] = array( 'client_id', (int) $user_id );
		} elseif ( ! empty( $args['client_id'] ) ) {
			$query['meta'][] = array( 'client_id', (int) $args['client_id'] );
		}
		if ( ! empty( $args['status'] ) && isset( self::statuses()[ $args['status'] ] ) ) {
			$query['meta'][] = array( 'status', $args['status'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$query['search'] = $args['search'];
		}
		$rows        = Foyerly_Store::find( 'project', $query );
		self::$tally = Foyerly_Store::tally( wp_list_pluck( $rows, 'id' ) );
		$out         = array_map( array( __CLASS__, 'serialize_project' ), $rows );
		self::$tally = null;
		return $out;
	}

	/**
	 * Create a project.
	 *
	 * @param array $data Fields.
	 * @return int|WP_Error
	 */
	public static function create_project( $data ) {
		$fields = self::clean_project( $data, true );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$fields['created_at'] = self::now();
		$id                   = Foyerly_Store::insert( 'project', $fields );
		if ( ! $id ) {
			return new WP_Error( 'foyerly_save', __( 'The project could not be saved.', 'mhr-foyerly-client-portal' ), array( 'status' => 500 ) );
		}
		self::log( $id, get_current_user_id(), 'project', sprintf( /* translators: %s: project title */ __( 'Project "%s" was created', 'mhr-foyerly-client-portal' ), $fields['title'] ) );
		return $id;
	}

	/**
	 * Update a project.
	 *
	 * @param int   $id   Project ID.
	 * @param array $data Fields.
	 * @return true|WP_Error
	 */
	public static function update_project( $id, $data ) {
		$old = self::get_project_row( $id );
		if ( ! $old ) {
			return new WP_Error( 'foyerly_not_found', __( 'Project not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		$fields = self::clean_project( $data, false );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$fields['updated_at'] = self::now();
		Foyerly_Store::update( 'project', (int) $id, $fields );
		if ( isset( $fields['status'] ) && $fields['status'] !== $old->status ) {
			$labels = self::statuses();
			self::log( $id, get_current_user_id(), 'status', sprintf( /* translators: %s: status */ __( 'Status changed to %s', 'mhr-foyerly-client-portal' ), $labels[ $fields['status'] ] ) );
			do_action( 'foyerly_project_status_changed', $id, $fields['status'], $old->status );
		}
		if ( isset( $fields['milestones'] ) ) {
			$before = array();
			foreach ( self::decode_milestones( $old->milestones ) as $m ) {
				$before[ $m['id'] ] = $m['done'];
			}
			foreach ( self::decode_milestones( $fields['milestones'] ) as $m ) {
				if ( $m['done'] && empty( $before[ $m['id'] ] ) ) {
					self::log( $id, get_current_user_id(), 'milestone', sprintf( /* translators: %s: milestone title */ __( 'Milestone "%s" reached', 'mhr-foyerly-client-portal' ), $m['title'] ) );
				}
			}
		}
		return true;
	}

	/**
	 * Validate and sanitise project fields.
	 *
	 * @param array $data   Raw.
	 * @param bool  $create Creating.
	 * @return array|WP_Error
	 */
	private static function clean_project( $data, $create ) {
		$out = array();
		if ( $create || isset( $data['title'] ) ) {
			$title = isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '';
			if ( '' === $title ) {
				return new WP_Error( 'foyerly_title', __( 'Please enter a project title.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
			}
			$out['title'] = $title;
		}
		if ( $create || isset( $data['client_id'] ) ) {
			$client_id = isset( $data['client_id'] ) ? (int) $data['client_id'] : 0;
			if ( ! $client_id || ! self::is_client( $client_id ) ) {
				return new WP_Error( 'foyerly_client', __( 'Please choose a client.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
			}
			$out['client_id'] = $client_id;
		}
		if ( isset( $data['description'] ) ) {
			$out['description'] = wp_kses_post( $data['description'] );
		}
		if ( isset( $data['status'] ) && isset( self::statuses()[ $data['status'] ] ) ) {
			$out['status'] = $data['status'];
		}
		if ( isset( $data['manual_progress'] ) ) {
			$out['progress'] = max( 0, min( 100, (int) $data['manual_progress'] ) );
		}
		if ( isset( $data['start_date'] ) ) {
			$out['start_date'] = self::clean_date( $data['start_date'] ) ? self::clean_date( $data['start_date'] ) : null;
		}
		if ( isset( $data['due_date'] ) ) {
			$out['due_date'] = self::clean_date( $data['due_date'] ) ? self::clean_date( $data['due_date'] ) : null;
		}
		if ( isset( $data['milestones'] ) ) {
			$out['milestones'] = self::encode_milestones( $data['milestones'] );
		}
		return $out;
	}

	/**
	 * Delete a project and everything that belongs to it.
	 *
	 * @param int $id Project ID.
	 * @return void
	 */
	public static function delete_project( $id ) {
		$id = (int) $id;
		foreach ( self::files( $id ) as $file ) {
			Foyerly_Files::delete_stored( $file['id'] );
		}
		foreach ( array( 'message', 'file', 'task', 'activity' ) as $type ) {
			Foyerly_Store::delete_for_project( $type, $id );
		}
		Foyerly_Store::remove( 'project', $id );
		Foyerly_Files::remove_project_dir( $id );
	}

	/* ---------------------------------------------------------------- Activity */

	/**
	 * Add an activity entry.
	 *
	 * @param int    $project_id Project.
	 * @param int    $user_id    User.
	 * @param string $type       Type slug.
	 * @param string $text       Text.
	 * @return void
	 */
	public static function log( $project_id, $user_id, $type, $text ) {
		Foyerly_Store::insert(
			'activity',
			array(
				'project_id' => (int) $project_id,
				'user_id'    => (int) $user_id,
				'type'       => sanitize_key( $type ),
				'text'       => wp_strip_all_tags( $text ),
				'created_at' => self::now(),
			)
		);
		Foyerly_Store::update( 'project', (int) $project_id, array( 'updated_at' => self::now() ) );
	}

	/**
	 * List activity.
	 *
	 * @param int $project_id Project, 0 for all visible to the user.
	 * @param int $limit      Limit.
	 * @param int $user_id    User for visibility check when project is 0.
	 * @return array
	 */
	public static function activity( $project_id, $limit = 50, $user_id = 0 ) {
		$query = array( 'limit' => max( 1, min( 200, (int) $limit ) ) );
		if ( $project_id ) {
			$query['project_id'] = (int) $project_id;
		} elseif ( ! self::is_staff( $user_id ) ) {
			$query['project_ids'] = Foyerly_Store::ids( 'project', array( 'meta' => array( array( 'client_id', (int) $user_id ) ) ) );
		}
		$out = array();
		foreach ( Foyerly_Store::find( 'activity', $query ) as $r ) {
			$project = get_post( (int) $r->project_id );
			$out[]   = array(
				'id'            => (int) $r->id,
				'project_id'    => (int) $r->project_id,
				'project_title' => $project ? (string) $project->post_title : '',
				'type'          => (string) $r->type,
				'text'          => $r->text,
				'user'          => self::user_card( $r->user_id ),
				'time'          => self::ts( $r->created_at ),
			);
		}
		return $out;
	}

	/* ---------------------------------------------------------------- Messages */

	/**
	 * List messages.
	 *
	 * @param int $project_id Project.
	 * @param int $after      Only messages with an ID above this.
	 * @return array
	 */
	public static function messages( $project_id, $after = 0 ) {
		$rows = Foyerly_Store::find(
			'message',
			array(
				'project_id' => (int) $project_id,
				'limit'      => 500,
			)
		);
		$out  = array();
		foreach ( array_reverse( $rows ) as $r ) {
			if ( $r->id <= (int) $after ) {
				continue;
			}
			$out[] = array(
				'id'   => (int) $r->id,
				'body' => $r->body,
				'user' => self::user_card( $r->user_id ),
				'time' => self::ts( $r->created_at ),
			);
		}
		return $out;
	}

	/**
	 * Add a message.
	 *
	 * @param int    $project_id Project.
	 * @param int    $user_id    Author.
	 * @param string $body       Text.
	 * @return array|WP_Error
	 */
	public static function add_message( $project_id, $user_id, $body ) {
		$body = trim( sanitize_textarea_field( $body ) );
		if ( '' === $body ) {
			return new WP_Error( 'foyerly_empty', __( 'Please write a message first.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		if ( strlen( $body ) > 5000 ) {
			$body = substr( $body, 0, 5000 );
		}
		$id = Foyerly_Store::insert(
			'message',
			array(
				'project_id' => (int) $project_id,
				'user_id'    => (int) $user_id,
				'body'       => $body,
				'created_at' => self::now(),
			)
		);
		self::log( $project_id, $user_id, 'message', __( 'Sent a message', 'mhr-foyerly-client-portal' ) );
		do_action( 'foyerly_message_added', $id, $project_id, $user_id );
		return array(
			'id'   => $id,
			'body' => $body,
			'user' => self::user_card( $user_id ),
			'time' => time(),
		);
	}

	/* ---------------------------------------------------------------- Files */

	/**
	 * Public shape of a file row.
	 *
	 * @param object $r Row.
	 * @return array
	 */
	public static function serialize_file( $r ) {
		return array(
			'id'         => (int) $r->id,
			'project_id' => (int) $r->project_id,
			'name'       => $r->name,
			'size'       => (int) $r->size,
			'mime'       => $r->mime,
			'user'       => self::user_card( $r->user_id ),
			'time'       => self::ts( $r->created_at ),
			'url'        => Foyerly_Files::download_url( $r->id ),
			'image'      => 0 === strpos( $r->mime, 'image/' ) && 'image/svg+xml' !== $r->mime,
		);
	}

	/**
	 * List files of a project.
	 *
	 * @param int $project_id Project.
	 * @return array
	 */
	public static function files( $project_id ) {
		$rows = Foyerly_Store::find( 'file', array( 'project_id' => (int) $project_id ) );
		return array_map( array( __CLASS__, 'serialize_file' ), $rows );
	}

	/**
	 * Get a raw file row.
	 *
	 * @param int $id File ID.
	 * @return object|null
	 */
	public static function get_file_row( $id ) {
		return Foyerly_Store::get( 'file', $id );
	}

	/* ---------------------------------------------------------------- Tasks */

	/**
	 * Public shape of a task.
	 *
	 * @param object $r Row.
	 * @return array
	 */
	public static function serialize_task( $r ) {
		$overdue = 'open' === $r->status && $r->due_date && $r->due_date < gmdate( 'Y-m-d' );
		return array(
			'id'         => (int) $r->id,
			'project_id' => (int) $r->project_id,
			'title'      => $r->title,
			'assignee'   => $r->assignee,
			'due_date'   => (string) $r->due_date,
			'status'     => $r->status,
			'overdue'    => (bool) $overdue,
			'time'       => self::ts( $r->created_at ),
		);
	}

	/**
	 * List tasks.
	 *
	 * @param int $project_id Project.
	 * @return array
	 */
	public static function tasks( $project_id ) {
		$rows = Foyerly_Store::find( 'task', array( 'project_id' => (int) $project_id ) );
		usort(
			$rows,
			static function ( $a, $b ) {
				if ( $a->status !== $b->status ) {
					return strcmp( $a->status, $b->status );
				}
				$da = $a->due_date ? $a->due_date : '9999-99-99';
				$db = $b->due_date ? $b->due_date : '9999-99-99';
				if ( $da !== $db ) {
					return strcmp( $da, $db );
				}
				return $b->id - $a->id;
			}
		);
		return array_map( array( __CLASS__, 'serialize_task' ), $rows );
	}

	/**
	 * Get a raw task row.
	 *
	 * @param int $id Task ID.
	 * @return object|null
	 */
	public static function get_task_row( $id ) {
		return Foyerly_Store::get( 'task', $id );
	}

	/**
	 * Create a task.
	 *
	 * @param int   $project_id Project.
	 * @param array $data       Fields.
	 * @return array|WP_Error
	 */
	public static function add_task( $project_id, $data ) {
		$title = isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'foyerly_title', __( 'Please enter a task name.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		$assignee = ( isset( $data['assignee'] ) && 'client' === $data['assignee'] ) ? 'client' : 'team';
		$due      = self::clean_date( isset( $data['due_date'] ) ? $data['due_date'] : '' );
		$id       = Foyerly_Store::insert(
			'task',
			array(
				'project_id' => (int) $project_id,
				'title'      => $title,
				'assignee'   => $assignee,
				'due_date'   => $due ? $due : null,
				'status'     => 'open',
				'created_at' => self::now(),
			)
		);
		self::log( $project_id, get_current_user_id(), 'task', sprintf( /* translators: %s: task name */ __( 'Added task "%s"', 'mhr-foyerly-client-portal' ), $title ) );
		do_action( 'foyerly_task_added', $id, $project_id, $assignee );
		return self::serialize_task( self::get_task_row( $id ) );
	}

	/**
	 * Update a task.
	 *
	 * @param object $task Existing row.
	 * @param array  $data Fields.
	 * @return array
	 */
	public static function update_task( $task, $data ) {
		$fields = array();
		if ( isset( $data['title'] ) && '' !== trim( $data['title'] ) ) {
			$fields['title'] = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['assignee'] ) ) {
			$fields['assignee'] = 'client' === $data['assignee'] ? 'client' : 'team';
		}
		if ( isset( $data['due_date'] ) ) {
			$due                = self::clean_date( $data['due_date'] );
			$fields['due_date'] = $due ? $due : null;
		}
		if ( isset( $data['status'] ) && in_array( $data['status'], array( 'open', 'done' ), true ) && $data['status'] !== $task->status ) {
			$fields['status']       = $data['status'];
			$fields['completed_at'] = 'done' === $data['status'] ? self::now() : null;
			if ( 'done' === $data['status'] ) {
				self::log( $task->project_id, get_current_user_id(), 'task', sprintf( /* translators: %s: task name */ __( 'Completed task "%s"', 'mhr-foyerly-client-portal' ), $task->title ) );
			}
		}
		if ( $fields ) {
			Foyerly_Store::update( 'task', (int) $task->id, $fields );
		}
		return self::serialize_task( self::get_task_row( $task->id ) );
	}

	/* ---------------------------------------------------------------- Clients */

	/**
	 * Public shape of a client user.
	 *
	 * @param WP_User $user User.
	 * @return array
	 */
	public static function serialize_client( $user ) {
		$count = Foyerly_Store::count( 'project', array( 'meta' => array( array( 'client_id', (int) $user->ID ) ) ) );
		return array(
			'id'         => (int) $user->ID,
			'name'       => $user->display_name,
			'first_name' => (string) get_user_meta( $user->ID, 'first_name', true ),
			'last_name'  => (string) get_user_meta( $user->ID, 'last_name', true ),
			'email'      => $user->user_email,
			'company'    => (string) get_user_meta( $user->ID, 'foyerly_company', true ),
			'phone'      => (string) get_user_meta( $user->ID, 'foyerly_phone', true ),
			'avatar'     => self::avatar_url( $user->ID ),
			'projects'   => $count,
			'last_login' => (int) get_user_meta( $user->ID, 'foyerly_last_login', true ),
			'registered' => self::ts( $user->user_registered ),
		);
	}

	/**
	 * List clients.
	 *
	 * @param string $search Search term.
	 * @return array
	 */
	public static function clients( $search = '' ) {
		$args = array(
			'role'    => 'foyerly_client',
			'orderby' => 'display_name',
			'order'   => 'ASC',
			'number'  => 500,
		);
		if ( $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}
		$users = get_users( $args );
		if ( $search ) {
			$by_company = get_users(
				array(
					'role'         => 'foyerly_client',
					'orderby'      => 'display_name',
					'order'        => 'ASC',
					'number'       => 500,
					'meta_key'     => 'foyerly_company', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'   => $search, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'meta_compare' => 'LIKE',
				)
			);
			$seen       = array();
			$merged     = array();
			foreach ( array_merge( $users, $by_company ) as $u ) {
				if ( ! isset( $seen[ $u->ID ] ) ) {
					$seen[ $u->ID ] = true;
					$merged[]       = $u;
				}
			}
			$users = $merged;
		}
		return array_map( array( __CLASS__, 'serialize_client' ), $users );
	}

	/**
	 * Create a client user.
	 *
	 * @param array $data Fields: first_name, last_name, email, company, phone.
	 * @return WP_User|WP_Error
	 */
	public static function create_client( $data ) {
		$email = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'foyerly_email', __( 'Please enter a valid email address.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'foyerly_email_exists', __( 'A user with this email address already exists.', 'mhr-foyerly-client-portal' ), array( 'status' => 409 ) );
		}
		$first = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : '';
		$last  = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : '';
		$name  = trim( $first . ' ' . $last );
		if ( '' === $name ) {
			return new WP_Error( 'foyerly_name', __( 'Please enter the client name.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		$base  = sanitize_user( strstr( $email, '@', true ), true );
		$login = $base ? $base : 'client';
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = ( $base ? $base : 'client' ) . $i;
			++$i;
		}
		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 20 ),
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => $name,
				'nickname'     => $name,
				'role'         => 'foyerly_client',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
		update_user_meta( $user_id, 'foyerly_created', 1 );
		update_user_meta( $user_id, 'foyerly_company', isset( $data['company'] ) ? sanitize_text_field( $data['company'] ) : '' );
		update_user_meta( $user_id, 'foyerly_phone', isset( $data['phone'] ) ? sanitize_text_field( $data['phone'] ) : '' );
		return get_userdata( $user_id );
	}

	/**
	 * Update a client user.
	 *
	 * @param int   $user_id User.
	 * @param array $data    Fields.
	 * @return WP_User|WP_Error
	 */
	public static function update_client( $user_id, $data ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! self::is_managed_client( $user_id ) ) {
			return new WP_Error( 'foyerly_not_found', __( 'Client not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		$update = array( 'ID' => $user_id );
		if ( isset( $data['email'] ) ) {
			$email = sanitize_email( $data['email'] );
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'foyerly_email', __( 'Please enter a valid email address.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
			}
			$other = email_exists( $email );
			if ( $other && (int) $other !== (int) $user_id ) {
				return new WP_Error( 'foyerly_email_exists', __( 'A user with this email address already exists.', 'mhr-foyerly-client-portal' ), array( 'status' => 409 ) );
			}
			$update['user_email'] = $email;
		}
		$first = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : $user->first_name;
		$last  = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : $user->last_name;
		if ( isset( $data['first_name'] ) || isset( $data['last_name'] ) ) {
			$update['first_name']   = $first;
			$update['last_name']    = $last;
			$update['display_name'] = trim( $first . ' ' . $last ) ? trim( $first . ' ' . $last ) : $user->display_name;
		}
		$res = wp_update_user( $update );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( isset( $data['company'] ) ) {
			update_user_meta( $user_id, 'foyerly_company', sanitize_text_field( $data['company'] ) );
		}
		if ( isset( $data['phone'] ) ) {
			update_user_meta( $user_id, 'foyerly_phone', sanitize_text_field( $data['phone'] ) );
		}
		return get_userdata( $user_id );
	}

	/* ---------------------------------------------------------------- Dashboard */

	/**
	 * Numbers for the team dashboard.
	 *
	 * @return array
	 */
	public static function dashboard() {
		$by_status = array();
		foreach ( array_keys( self::statuses() ) as $status ) {
			$count = Foyerly_Store::count( 'project', array( 'meta' => array( array( 'status', $status ) ) ) );
			if ( $count ) {
				$by_status[ $status ] = $count;
			}
		}
		$today = gmdate( 'Y-m-d' );
		return array(
			'clients'       => count(
				get_users(
					array(
						'role'   => 'foyerly_client',
						'fields' => 'ID',
					)
				)
			),
			'projects'      => array_sum( $by_status ),
			'by_status'     => $by_status,
			'open_tasks'    => Foyerly_Store::count( 'task', array( 'meta' => array( array( 'status', 'open' ) ) ) ),
			'overdue_tasks' => Foyerly_Store::count(
				'task',
				array(
					'meta' => array(
						array( 'status', 'open' ),
						array( 'due_date', $today, '<', 'DATE' ),
					),
				)
			),
		);
	}

	/**
	 * Summary for a client's home screen.
	 *
	 * @param int $user_id Client user.
	 * @return array
	 */
	public static function client_summary( $user_id ) {
		$project_ids = Foyerly_Store::ids( 'project', array( 'meta' => array( array( 'client_id', (int) $user_id ) ) ) );
		return array(
			'open_tasks' => Foyerly_Store::count(
				'task',
				array(
					'project_ids' => $project_ids,
					'meta'        => array(
						array( 'status', 'open' ),
						array( 'assignee', 'client' ),
					),
				)
			),
		);
	}
}
