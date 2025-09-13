<?php
/**
 * Plugin Name: Sensei LMS — Smart Course Enroller
 * Plugin URI:  https://github.com/kamilkamieniarz/sensei-lms-smart-course-enroller
 * Description: Narzędzie dla admina: hurtowe zapisywanie użytkownika (po ID/e-mailu/loginie) na wybrane kursy Sensei LMS.
 * Version:     0.1.0
 * Author:      Kamil Kamieniarz
 * Author URI:  https://www.linkedin.com/in/kamil-kamieniarz/
 * License:     MIT
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: sensei-lms-smart-course-enroller
 */

if ( ! defined( 'ABSPATH' ) ) exit;

final class SCE_Plugin {
	const SLUG = 'sensei-lms-smart-course-enroller';

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ] );
		add_action( 'admin_post_sce_enrol', [ __CLASS__, 'handle_form' ] );
	}

	public static function admin_menu() {
		add_menu_page(
			__( 'Smart Course Enroller', 'sensei-lms-smart-course-enroller' ),
			__( 'Course Enroller', 'sensei-lms-smart-course-enroller' ),
			'manage_options',
			self::SLUG,
			[ __CLASS__, 'render_page' ],
			'dashicons-welcome-learn-more',
			58
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sensei-lms-smart-course-enroller' ) );
		}

		$courses = get_posts( [
			'post_type'        => 'course',
			'posts_per_page'   => -1,
			'post_status'      => 'publish',
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		] );

		$status  = isset( $_GET['sce_status'] ) ? sanitize_text_field( $_GET['sce_status'] ) : '';
		$ok      = isset( $_GET['ok'] ) ? intval( $_GET['ok'] ) : 0;
		$err_cnt = isset( $_GET['err'] ) ? intval( $_GET['err'] ) : 0;

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Smart Course Enroller', 'sensei-lms-smart-course-enroller' ) . '</h1>';

		if ( 'done' === $status ) {
			printf(
				'<div class="notice notice-success"><p>%s</p></div>',
				esc_html( sprintf( __( 'Zapisano do %d kursów. Błędy: %d.', 'sensei-lms-smart-course-enroller' ), $ok, $err_cnt ) )
			);
		} elseif ( 'user_not_found' === $status ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Nie znaleziono użytkownika po podanych danych.', 'sensei-lms-smart-course-enroller' ) . '</p></div>';
		} elseif ( 'no_courses' === $status ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Nie wybrano żadnych kursów.', 'sensei-lms-smart-course-enroller' ) . '</p></div>';
		} elseif ( 'sensei_missing' === $status ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Brak Sensei LMS – nie można zapisać na kurs.', 'sensei-lms-smart-course-enroller' ) . '</p></div>';
		}

		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'sce_enrol_action', 'sce_nonce' ); ?>
			<input type="hidden" name="action" value="sce_enrol" />

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sce_user_identifier"><?php esc_html_e( 'Użytkownik (ID / e-mail / login)', 'sensei-lms-smart-course-enroller' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" required id="sce_user_identifier" name="user_identifier" placeholder="np. 123 | user@example.com | jan" />
						<p class="description"><?php esc_html_e( 'Podaj ID, e-mail albo login. System sam rozpozna format.', 'sensei-lms-smart-course-enroller' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Kursy do zapisania', 'sensei-lms-smart-course-enroller' ); ?></th>
					<td>
						<?php if ( $courses ) : ?>
							<fieldset style="max-height: 320px; overflow: auto; border:1px solid #ddd; padding:8px;">
								<?php foreach ( $courses as $course ) : ?>
									<label style="display:block;margin-bottom:6px;">
										<input type="checkbox" name="course_ids[]" value="<?php echo esc_attr( $course->ID ); ?>" />
										<?php echo esc_html( $course->post_title ); ?> (ID: <?php echo intval( $course->ID ); ?>)
									</label>
								<?php endforeach; ?>
							</fieldset>
						<?php else : ?>
							<p><?php esc_html_e( 'Brak opublikowanych kursów.', 'sensei-lms-smart-course-enroller' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Zaznacz jeden lub wiele kursów.', 'sensei-lms-smart-course-enroller' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Zapisz użytkownika na wybrane kursy', 'sensei-lms-smart-course-enroller' ) ); ?>
		</form>

		<p><em><?php esc_html_e( 'Uwaga: jeśli zapisy kontrolują płatności/membership, ręczny enrolment może być nadpisany przez reguły Sensei/Woo.', 'sensei-lms-smart-course-enroller' ); ?></em></p>
		</div>
		<?php
	}

	public static function handle_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sensei-lms-smart-course-enroller' ) );
		}
		check_admin_referer( 'sce_enrol_action', 'sce_nonce' );

		$user_input = isset( $_POST['user_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['user_identifier'] ) ) : '';
		$course_ids = isset( $_POST['course_ids'] ) ? array_map( 'intval', (array) $_POST['course_ids'] ) : [];

		if ( empty( $course_ids ) ) {
			self::redirect( [ 'sce_status' => 'no_courses' ] );
		}

		// Rozpoznaj użytkownika po e-mailu, ID lub loginie.
		$user = false;
		if ( is_email( $user_input ) ) {
			$user = get_user_by( 'email', $user_input );
		} elseif ( is_numeric( $user_input ) ) {
			$user = get_user_by( 'ID', (int) $user_input );
		} else {
			$user = get_user_by( 'login', $user_input );
		}

		if ( ! $user ) {
			self::redirect( [ 'sce_status' => 'user_not_found' ] );
		}

		$uid    = (int) $user->ID;
		$ok     = 0;
		$errors = 0;

		// Wymagaj Sensei LMS.
		if ( ! class_exists( 'Sensei_Course_Enrolment' ) && ! class_exists( 'Sensei_Utils' ) ) {
			self::redirect( [ 'sce_status' => 'sensei_missing' ] );
		}

		foreach ( $course_ids as $cid ) {
			if ( $cid <= 0 ) { continue; }

			$result = false;

			// Preferowana ścieżka (nowe Sensei).
			if ( class_exists( 'Sensei_Course_Enrolment' ) ) {
				$course_enrolment = Sensei_Course_Enrolment::get_course_instance( $cid );
				$result = $course_enrolment->enrol( $uid ); // bool
			}
			// Fallback (starsze Sensei).
			elseif ( class_exists( 'Sensei_Utils' ) ) {
				Sensei_Utils::user_start_course( $uid, $cid );
				$result = true;
			}

			if ( $result ) { $ok++; } else { $errors++; }
		}

		self::redirect( [ 'sce_status' => 'done', 'ok' => $ok, 'err' => $errors ] );
	}

	private static function redirect( array $params ) {
		$url = add_query_arg( $params, admin_url( 'admin.php?page=' . self::SLUG ) );
		wp_safe_redirect( $url );
		exit;
	}
}

SCE_Plugin::init();
