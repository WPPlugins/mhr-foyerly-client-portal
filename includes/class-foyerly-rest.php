<?php
/**
 * REST API used by the portal and dashboard screens.
 *
 * @package Foyerly
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST controller.
 */
class Foyerly_Rest {

	const NS = 'foyerly/v1';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Permission: team member.
	 *
	 * @return bool
	 */
	public static function can_staff() {
		return current_user_can( 'manage_foyerly' );
	}

	/**
	 * Permission: any signed-in portal user.
	 *
	 * @return bool
	 */
	public static function can_portal() {
		return is_user_logged_in() && ( current_user_can( 'manage_foyerly' ) || Foyerly_Data::is_client() );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function routes() {
		$staff  = array( __CLASS__, 'can_staff' );
		$portal = array( __CLASS__, 'can_portal' );
		$id     = '(?P<id>\d+)';

		$map = array(
			array( '/home', 'GET', 'home', $portal ),
			array( '/dashboard', 'GET', 'dashboard', $staff ),
			array( '/hide-pro', 'POST', 'hide_pro', $staff ),
			array( '/settings', 'GET', 'get_settings', $staff ),
			array( '/settings', 'POST', 'save_settings', $staff ),
			array( '/clients', 'GET', 'list_clients', $staff ),
			array( '/clients', 'POST', 'create_client', $staff ),
			array( "/clients/$id", 'PUT', 'update_client', $staff ),
			array( "/clients/$id", 'DELETE', 'delete_client', $staff ),
			array( "/clients/$id/invite", 'POST', 'invite_client', $staff ),
			array( '/projects', 'GET', 'list_projects', $portal ),
			array( '/projects', 'POST', 'create_project', $staff ),
			array( "/projects/$id", 'GET', 'get_project', $portal ),
			array( "/projects/$id", 'PUT', 'update_project', $staff ),
			array( "/projects/$id", 'DELETE', 'delete_project', $staff ),
			array( "/projects/$id/activity", 'GET', 'project_activity', $portal ),
			array( "/projects/$id/messages", 'GET', 'list_messages', $portal ),
			array( "/projects/$id/messages", 'POST', 'add_message', $portal ),
			array( "/projects/$id/files", 'GET', 'list_files', $portal ),
			array( "/projects/$id/files", 'POST', 'upload_file', $portal ),
			array( "/projects/$id/tasks", 'GET', 'list_tasks', $portal ),
			array( "/projects/$id/tasks", 'POST', 'add_task', $staff ),
			array( "/files/$id", 'DELETE', 'delete_file', $portal ),
			array( "/tasks/$id", 'PUT', 'update_task', $portal ),
			array( "/tasks/$id", 'DELETE', 'delete_task', $staff ),
		);

		foreach ( $map as $r ) {
			register_rest_route(
				self::NS,
				$r[0],
				array(
					'methods'             => $r[1],
					'callback'            => array( __CLASS__, $r[2] ),
					'permission_callback' => $r[3],
				)
			);
		}
	}

	/**
	 * Load a project the current user may see.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return object|WP_Error
	 */
	private static function project( $req ) {
		$row = Foyerly_Data::can_access( (int) $req['id'] );
		if ( ! $row ) {
			return new WP_Error( 'foyerly_forbidden', __( 'You do not have access to this project.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		return $row;
	}

	/* ------------------------------------------------------------- Home */

	/**
	 * Home data for the portal.
	 *
	 * @return WP_REST_Response
	 */
	public static function home() {
		$uid = get_current_user_id();
		return rest_ensure_response(
			array(
				'summary'  => Foyerly_Data::client_summary( $uid ),
				'activity' => Foyerly_Data::activity( 0, 8, $uid ),
				'projects' => Foyerly_Data::list_projects( $uid ),
			)
		);
	}

	/**
	 * Remember that this team member hid the Pro card.
	 *
	 * @return WP_REST_Response
	 */
	public static function hide_pro() {
		update_user_meta( get_current_user_id(), 'foyerly_hide_pro', 1 );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/* ------------------------------------------------------------- Team */

	/**
	 * Dashboard numbers.
	 *
	 * @return WP_REST_Response
	 */
	public static function dashboard() {
		return rest_ensure_response(
			array(
				'stats'    => Foyerly_Data::dashboard(),
				'activity' => Foyerly_Data::activity( 0, 12, get_current_user_id() ),
				'projects' => array_slice( Foyerly_Data::list_projects( get_current_user_id() ), 0, 6 ),
			)
		);
	}

	/**
	 * Get settings.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( Foyerly_Settings::all() );
	}

	/**
	 * Save settings.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function save_settings( $req ) {
		return rest_ensure_response( Foyerly_Settings::save( (array) $req->get_json_params() ) );
	}

	/**
	 * List clients.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function list_clients( $req ) {
		return rest_ensure_response( Foyerly_Data::clients( sanitize_text_field( (string) $req->get_param( 'search' ) ) ) );
	}

	/**
	 * Create client.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_client( $req ) {
		$data = (array) $req->get_json_params();
		$user = Foyerly_Data::create_client( $data );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		$mailed = false;
		if ( ! empty( $data['send_invite'] ) ) {
			$mailed = Foyerly_Notify::send_welcome( $user );
		}
		$out           = Foyerly_Data::serialize_client( $user );
		$out['mailed'] = (bool) $mailed;
		return rest_ensure_response( $out );
	}

	/**
	 * Update client.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_client( $req ) {
		$user = Foyerly_Data::update_client( (int) $req['id'], (array) $req->get_json_params() );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		return rest_ensure_response( Foyerly_Data::serialize_client( $user ) );
	}

	/**
	 * Delete client.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_client( $req ) {
		$id = (int) $req['id'];
		if ( ! Foyerly_Data::is_managed_client( $id ) ) {
			return new WP_Error( 'foyerly_not_found', __( 'Client not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		if ( Foyerly_Data::list_projects( get_current_user_id(), array( 'client_id' => $id ) ) ) {
			return new WP_Error( 'foyerly_has_projects', __( 'This client still has projects. Delete or move those projects first.', 'mhr-foyerly-client-portal' ), array( 'status' => 409 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Resend the welcome email.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function invite_client( $req ) {
		$id   = (int) $req['id'];
		$user = Foyerly_Data::is_managed_client( $id ) ? get_userdata( $id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'foyerly_not_found', __( 'Client not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'mailed' => (bool) Foyerly_Notify::send_welcome( $user ) ) );
	}

	/* ------------------------------------------------------------- Projects */

	/**
	 * List projects.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function list_projects( $req ) {
		return rest_ensure_response(
			Foyerly_Data::list_projects(
				get_current_user_id(),
				array(
					'client_id' => (int) $req->get_param( 'client_id' ),
					'status'    => sanitize_key( (string) $req->get_param( 'status' ) ),
					'search'    => sanitize_text_field( (string) $req->get_param( 'search' ) ),
				)
			)
		);
	}

	/**
	 * Create project.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_project( $req ) {
		$id = Foyerly_Data::create_project( (array) $req->get_json_params() );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return rest_ensure_response( Foyerly_Data::serialize_project( Foyerly_Data::get_project_row( $id ) ) );
	}

	/**
	 * Get one project.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_project( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return rest_ensure_response( Foyerly_Data::serialize_project( $row ) );
	}

	/**
	 * Update project.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_project( $req ) {
		$res = Foyerly_Data::update_project( (int) $req['id'], (array) $req->get_json_params() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( Foyerly_Data::serialize_project( Foyerly_Data::get_project_row( (int) $req['id'] ) ) );
	}

	/**
	 * Delete project.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_project( $req ) {
		if ( ! Foyerly_Data::get_project_row( (int) $req['id'] ) ) {
			return new WP_Error( 'foyerly_not_found', __( 'Project not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		Foyerly_Data::delete_project( (int) $req['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Project activity.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function project_activity( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return rest_ensure_response( Foyerly_Data::activity( (int) $row->id, 60 ) );
	}

	/* ------------------------------------------------------------- Messages */

	/**
	 * List messages.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function list_messages( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return rest_ensure_response( Foyerly_Data::messages( (int) $row->id, (int) $req->get_param( 'after' ) ) );
	}

	/**
	 * Post a message.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function add_message( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		if ( ! Foyerly_Data::is_staff() && ! Foyerly_Settings::get( 'allow_messages' ) ) {
			return new WP_Error( 'foyerly_forbidden', __( 'Messages are turned off.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		$msg = Foyerly_Data::add_message( (int) $row->id, get_current_user_id(), (string) $req->get_param( 'body' ) );
		return is_wp_error( $msg ) ? $msg : rest_ensure_response( $msg );
	}

	/* ------------------------------------------------------------- Files */

	/**
	 * List files.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function list_files( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return rest_ensure_response( Foyerly_Data::files( (int) $row->id ) );
	}

	/**
	 * Upload a file.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function upload_file( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$staff = Foyerly_Data::is_staff();
		if ( ! $staff && ! Foyerly_Settings::get( 'allow_uploads' ) ) {
			return new WP_Error( 'foyerly_forbidden', __( 'Uploads are turned off.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		$files = $req->get_file_params();
		if ( empty( $files['file'] ) ) {
			return new WP_Error( 'foyerly_no_file', __( 'No file was received.', 'mhr-foyerly-client-portal' ), array( 'status' => 400 ) );
		}
		$file = Foyerly_Files::store_upload( (int) $row->id, get_current_user_id(), $files['file'] );
		return is_wp_error( $file ) ? $file : rest_ensure_response( $file );
	}

	/**
	 * Delete a file.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_file( $req ) {
		$file = Foyerly_Data::get_file_row( (int) $req['id'] );
		if ( ! $file || ! Foyerly_Data::can_access( $file->project_id ) ) {
			return new WP_Error( 'foyerly_forbidden', __( 'You do not have access to this file.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		if ( ! Foyerly_Data::is_staff() && get_current_user_id() !== (int) $file->user_id ) {
			return new WP_Error( 'foyerly_forbidden', __( 'You can only remove your own files.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		Foyerly_Files::delete_stored( $file->id );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/* ------------------------------------------------------------- Tasks */

	/**
	 * List tasks.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function list_tasks( $req ) {
		$row = self::project( $req );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return rest_ensure_response( Foyerly_Data::tasks( (int) $row->id ) );
	}

	/**
	 * Add a task.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function add_task( $req ) {
		if ( ! Foyerly_Data::get_project_row( (int) $req['id'] ) ) {
			return new WP_Error( 'foyerly_not_found', __( 'Project not found.', 'mhr-foyerly-client-portal' ), array( 'status' => 404 ) );
		}
		$task = Foyerly_Data::add_task( (int) $req['id'], (array) $req->get_json_params() );
		return is_wp_error( $task ) ? $task : rest_ensure_response( $task );
	}

	/**
	 * Update a task.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_task( $req ) {
		$task = Foyerly_Data::get_task_row( (int) $req['id'] );
		if ( ! $task || ! Foyerly_Data::can_access( $task->project_id ) ) {
			return new WP_Error( 'foyerly_forbidden', __( 'You do not have access to this task.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
		}
		$data = (array) $req->get_json_params();
		if ( ! Foyerly_Data::is_staff() ) {
			if ( 'client' !== $task->assignee ) {
				return new WP_Error( 'foyerly_forbidden', __( 'This task belongs to the team.', 'mhr-foyerly-client-portal' ), array( 'status' => 403 ) );
			}
			$data = array_intersect_key( $data, array( 'status' => 1 ) );
		}
		return rest_ensure_response( Foyerly_Data::update_task( $task, $data ) );
	}

	/**
	 * Delete a task.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_task( $req ) {
		Foyerly_Store::remove( 'task', (int) $req['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}
}
