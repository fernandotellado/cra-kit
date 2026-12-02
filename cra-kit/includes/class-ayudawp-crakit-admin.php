<?php
/**
 * Admin screen: Tools > CRA Kit.
 *
 * @package AyudaWP\CraKit
 */

namespace AyudaWP\CraKit;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen, form handlers and downloads.
 */
final class Admin {

	const PAGE        = 'cra-kit';
	const RESULT_KEY  = 'ayudawp_crakit_result_';
	const NOTICE_KEY  = 'ayudawp_crakit_notice_';
	const LAST_META   = 'ayudawp_crakit_last';
	const FORMATS     = array( 'cyclonedx', 'spdx', 'md' );
	const OUTPUT_KEYS = array( 'cdx', 'spdx', 'md' );

	/**
	 * Single instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Hook suffix of the screen.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Returns the single instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers the hooks.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_ayudawp_crakit_scan', array( $this, 'handle_scan' ) );
		add_action( 'admin_post_ayudawp_crakit_download', array( $this, 'handle_download' ) );
		add_action( 'admin_post_ayudawp_crakit_clear', array( $this, 'handle_clear' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AYUDAWP_CRAKIT_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Who may use the tool. It reads the files of any installed plugin or
	 * theme, which on a network are shared by every site.
	 */
	public static function capability(): string {
		return is_multisite() ? 'manage_network_plugins' : 'activate_plugins';
	}

	/**
	 * Tools > CRA Kit.
	 */
	public function menu(): void {
		$this->hook = (string) add_management_page(
			__( 'CRA Kit', 'cra-kit' ),
			__( 'CRA Kit', 'cra-kit' ),
			self::capability(),
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Styles, only on this screen.
	 *
	 * @param string $hook Current admin page.
	 */
	public function assets( $hook ): void {
		if ( $hook !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'ayudawp-crakit-admin', AYUDAWP_CRAKIT_URL . 'assets/css/admin.css', array(), AYUDAWP_CRAKIT_VERSION );
	}

	/**
	 * Link from the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function action_links( $links ): array {
		if ( current_user_can( self::capability() ) ) {
			array_unshift(
				$links,
				'<a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Open', 'cra-kit' ) . '</a>'
			);
		}
		return (array) $links;
	}

	/**
	 * Screen URL.
	 */
	private static function page_url( string $anchor = '' ): string {
		return admin_url( 'tools.php?page=' . self::PAGE ) . ( '' !== $anchor ? '#' . $anchor : '' );
	}

	/**
	 * Stores a one-off message for the current user.
	 */
	private static function notice( string $code ): void {
		set_transient( self::NOTICE_KEY . get_current_user_id(), $code, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Ends a handler with an error message.
	 */
	private static function fail( string $code ): void {
		self::notice( $code );
		wp_safe_redirect( self::page_url( 'ayudawp-crakit-sbom' ) );
		exit;
	}

	/**
	 * Messages shown after a redirect.
	 */
	private static function notice_text( string $code ): string {
		$messages = array(
			'no_target'   => __( 'Choose a plugin or a theme, or upload a zip file.', 'cra-kit' ),
			'bad_target'  => __( 'That plugin or theme is not installed on this site.', 'cra-kit' ),
			'no_format'   => __( 'Choose at least one output.', 'cra-kit' ),
			'upload'      => __( 'The zip file could not be uploaded.', 'cra-kit' ),
			'not_zip'     => __( 'The uploaded file is not a zip file.', 'cra-kit' ),
			'zip_missing' => __( 'This server cannot open zip files (the PHP zip extension is missing). Pick an installed plugin or theme instead.', 'cra-kit' ),
			'zip_open'    => __( 'The zip file could not be opened.', 'cra-kit' ),
			'zip_unsafe'  => __( 'The zip file contains paths outside its own folder and was not extracted.', 'cra-kit' ),
			'zip_too_big' => __( 'The zip file is too big once extracted.', 'cra-kit' ),
			'zip_extract' => __( 'The zip file could not be extracted to the temporary folder.', 'cra-kit' ),
			'copy'        => __( 'The plugin file could not be copied to the temporary folder.', 'cra-kit' ),
			'expired'     => __( 'That result is no longer available. Generate it again.', 'cra-kit' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : '';
	}

	/**
	 * Plugins and themes that can be analysed.
	 *
	 * @return array{plugins:array<string,string>,themes:array<string,string>}
	 */
	private static function targets(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = array();
		foreach ( get_plugins() as $file => $data ) {
			$plugins[ 'plugin:' . $file ] = $data['Name'] . ( '' !== $data['Version'] ? ' ' . $data['Version'] : '' );
		}
		$themes = array();
		foreach ( wp_get_themes() as $stylesheet => $theme ) {
			$themes[ 'theme:' . $stylesheet ] = $theme->get( 'Name' ) . ( '' !== (string) $theme->get( 'Version' ) ? ' ' . $theme->get( 'Version' ) : '' );
		}
		asort( $plugins, SORT_NATURAL | SORT_FLAG_CASE );
		asort( $themes, SORT_NATURAL | SORT_FLAG_CASE );
		return array(
			'plugins' => $plugins,
			'themes'  => $themes,
		);
	}

	/**
	 * Last options used by this user, with defaults.
	 *
	 * @return array<string,mixed>
	 */
	private static function last_options(): array {
		$stored = get_user_meta( get_current_user_id(), self::LAST_META, true );
		$stored = is_array( $stored ) ? $stored : array();
		return array_merge(
			array(
				'target'  => '',
				'formats' => array( 'cyclonedx', 'md' ),
				'lang'    => 0 === strpos( get_user_locale(), 'es' ) ? 'es' : 'en',
				'online'  => false,
				'exclude' => '',
			),
			$stored
		);
	}

	/**
	 * Runs a scan and stores the result for the current user.
	 */
	public function handle_scan(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to use this tool.', 'cra-kit' ), 403 );
		}
		check_admin_referer( 'ayudawp_crakit_scan', 'ayudawp_crakit_nonce' );

		require_once AYUDAWP_CRAKIT_DIR . 'includes/engine.php';

		$source = isset( $_POST['ayudawp_crakit_source'] ) ? sanitize_key( wp_unslash( $_POST['ayudawp_crakit_source'] ) ) : 'installed';

		$formats = array();
		if ( isset( $_POST['ayudawp_crakit_formats'] ) && is_array( $_POST['ayudawp_crakit_formats'] ) ) {
			$formats = array_values( array_intersect( self::FORMATS, array_map( 'sanitize_key', wp_unslash( $_POST['ayudawp_crakit_formats'] ) ) ) );
		}
		if ( ! $formats ) {
			self::fail( 'no_format' );
			exit;
		}

		$lang   = isset( $_POST['ayudawp_crakit_lang'] ) && 'en' === sanitize_key( wp_unslash( $_POST['ayudawp_crakit_lang'] ) ) ? 'en' : 'es';
		$online = ! empty( $_POST['ayudawp_crakit_online'] );

		$exclude_raw = isset( $_POST['ayudawp_crakit_exclude'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_crakit_exclude'] ) ) : '';
		$exclude     = array();
		foreach ( explode( ',', $exclude_raw ) as $dir ) {
			$dir = trim( str_replace( '\\', '/', $dir ), " /\t" );
			if ( '' !== $dir && false === strpos( $dir, '..' ) && preg_match( '#^[A-Za-z0-9._\-/]+$#', $dir ) ) {
				$exclude[] = $dir;
			}
		}

		$target  = '';
		$root    = '';
		$slug    = '';
		$label   = '';
		$cleanup = '';

		try {
			if ( 'zip' === $source ) {
				$upload = array();
				if ( isset( $_FILES['ayudawp_crakit_zip'] ) && is_array( $_FILES['ayudawp_crakit_zip'] ) ) {
					$upload = array(
						'error'    => isset( $_FILES['ayudawp_crakit_zip']['error'] ) ? (int) $_FILES['ayudawp_crakit_zip']['error'] : UPLOAD_ERR_NO_FILE,
						// $_FILES is not slashed by WordPress, and wp_unslash() would break Windows paths.
						// The path is written by PHP and prepare_zip() refuses it unless is_uploaded_file() agrees.
						'tmp_name' => isset( $_FILES['ayudawp_crakit_zip']['tmp_name'] ) ? sanitize_text_field( (string) $_FILES['ayudawp_crakit_zip']['tmp_name'] ) : '',
						'name'     => isset( $_FILES['ayudawp_crakit_zip']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['ayudawp_crakit_zip']['name'] ) ) : '',
						'size'     => isset( $_FILES['ayudawp_crakit_zip']['size'] ) ? (int) $_FILES['ayudawp_crakit_zip']['size'] : 0,
					);
				}
				list( $root, $slug, $label, $cleanup ) = $this->prepare_zip( $upload );
			} else {
				$target = isset( $_POST['ayudawp_crakit_target'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_crakit_target'] ) ) : '';
				list( $root, $slug, $label, $cleanup ) = $this->prepare_installed( $target );
			}

			wp_raise_memory_limit( 'admin' );

			$result = Runner::run(
				$root,
				array(
					'formats' => $formats,
					'lang'    => $lang,
					'online'  => $online,
					'exclude' => $exclude,
					'slug'    => $slug,
					'source'  => $label,
				)
			);
		} catch ( \Throwable $e ) {
			Files::remove_dir( $cleanup );
			if ( $e instanceof \RuntimeException ) {
				self::fail( $e->getMessage() );
				exit;
			}
			throw $e;
		}
		Files::remove_dir( $cleanup );

		$files = array();
		foreach ( array_keys( $result['outputs'] ) as $key ) {
			$files[ $key ] = Runner::filename( $result['base'], $key, $result['lang'] );
		}
		$result['files']     = $files;
		$result['generated'] = time();

		$user_id = get_current_user_id();
		set_transient( self::RESULT_KEY . $user_id, $result, HOUR_IN_SECONDS );
		update_user_meta(
			$user_id,
			self::LAST_META,
			array(
				'target'  => $target,
				'formats' => $formats,
				'lang'    => $lang,
				'online'  => $online,
				'exclude' => implode( ', ', $exclude ),
			)
		);

		wp_safe_redirect( self::page_url( 'ayudawp-crakit-result' ) );
		exit;
	}

	/**
	 * Resolves an installed plugin or theme chosen from the list.
	 *
	 * @return array{0:string,1:string,2:string,3:string} Root, slug, label, temporary folder.
	 * @throws \RuntimeException With a notice code.
	 */
	private function prepare_installed( string $target ): array {
		if ( '' === $target ) {
			throw new \RuntimeException( 'no_target' );
		}
		$targets = self::targets();

		if ( isset( $targets['themes'][ $target ] ) ) {
			$theme = wp_get_theme( substr( $target, 6 ) );
			return array( $theme->get_stylesheet_directory(), $theme->get_stylesheet(), $theme->get_stylesheet(), '' );
		}

		if ( ! isset( $targets['plugins'][ $target ] ) ) {
			throw new \RuntimeException( 'bad_target' );
		}

		$file = substr( $target, 7 );
		$dir  = dirname( $file );
		if ( '.' !== $dir ) {
			return array( WP_PLUGIN_DIR . '/' . $dir, $dir, $dir, '' );
		}

		// Single-file plugin: copy it alone, so the scan does not walk the whole plugins folder.
		$slug = (string) preg_replace( '/\.php$/', '', $file );
		$tmp  = trailingslashit( get_temp_dir() ) . 'cra-kit-' . wp_generate_password( 12, false );
		if ( ! wp_mkdir_p( $tmp . '/' . $slug ) || ! copy( WP_PLUGIN_DIR . '/' . $file, $tmp . '/' . $slug . '/' . $file ) ) {
			Files::remove_dir( $tmp );
			throw new \RuntimeException( 'copy' );
		}
		return array( $tmp . '/' . $slug, $slug, $file, $tmp );
	}

	/**
	 * Checks and extracts the uploaded zip. It is read from PHP's upload
	 * folder and extracted to a private temporary folder: no copy is ever
	 * stored in the public uploads folder.
	 *
	 * @param array<string,mixed> $upload Upload data from handle_scan().
	 * @return array{0:string,1:string,2:string,3:string} Root, slug, label, temporary folder.
	 * @throws \RuntimeException With a notice code.
	 */
	private function prepare_zip( array $upload ): array {
		if ( ! $upload || UPLOAD_ERR_OK !== $upload['error'] ) {
			throw new \RuntimeException( 'upload' );
		}
		$tmp_name = (string) $upload['tmp_name'];
		$name     = (string) $upload['name'];
		$size     = (int) $upload['size'];

		if ( ! is_uploaded_file( $tmp_name ) || $size <= 0 || $size > wp_max_upload_size() ) {
			throw new \RuntimeException( 'upload' );
		}
		$check = wp_check_filetype_and_ext( $tmp_name, $name, array( 'zip' => 'application/zip' ) );
		if ( 'zip' !== $check['ext'] ) {
			throw new \RuntimeException( 'not_zip' );
		}

		$zip = Files::extract_zip( $tmp_name, get_temp_dir() );
		if ( preg_match( '/^cra-kit-/', $zip['name'] ) ) {
			$zip['name'] = (string) preg_replace( '/\.zip$/i', '', $name );
		}
		return array( $zip['root'], $zip['name'], $name, $zip['tmp'] );
	}

	/**
	 * Sends one of the generated files.
	 */
	public function handle_download(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to use this tool.', 'cra-kit' ), 403 );
		}
		check_admin_referer( 'ayudawp_crakit_download' );

		$key    = isset( $_GET['ayudawp_crakit_file'] ) ? sanitize_key( wp_unslash( $_GET['ayudawp_crakit_file'] ) ) : '';
		$result = get_transient( self::RESULT_KEY . get_current_user_id() );
		if ( ! in_array( $key, self::OUTPUT_KEYS, true ) || ! is_array( $result ) || ! isset( $result['outputs'][ $key ], $result['files'][ $key ] ) ) {
			self::notice( 'expired' );
			wp_safe_redirect( self::page_url() );
			exit;
		}

		// Built by Runner::filename() from a slug limited to [a-z0-9-] and a version limited to [A-Za-z0-9.-].
		// sanitize_file_name() would rename "x.cdx.json" to "x.cdx_.json".
		$filename = (string) preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $result['files'][ $key ] );
		nocache_headers();
		header( 'Content-Type: ' . ( 'md' === $key ? 'text/markdown' : 'application/json' ) . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// A file download, not HTML: escaping would corrupt the JSON and the Markdown.
		$out = fopen( 'php://output', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streams the download to the browser, not a file on disk.
		fwrite( $out, (string) $result['outputs'][ $key ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- see above.
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see above.
		exit;
	}

	/**
	 * Discards the stored result.
	 */
	public function handle_clear(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to use this tool.', 'cra-kit' ), 403 );
		}
		check_admin_referer( 'ayudawp_crakit_clear', 'ayudawp_crakit_nonce' );
		delete_transient( self::RESULT_KEY . get_current_user_id() );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Renders the screen.
	 */
	public function render(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to use this tool.', 'cra-kit' ), 403 );
		}

		$user_id = get_current_user_id();
		$notice  = get_transient( self::NOTICE_KEY . $user_id );
		if ( false !== $notice ) {
			delete_transient( self::NOTICE_KEY . $user_id );
		}
		$result = get_transient( self::RESULT_KEY . $user_id );
		?>
		<div class="wrap ayudawp-crakit">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<p class="ayudawp-crakit-intro">
				<?php esc_html_e( 'Builds the component list (SBOM) of a plugin or theme you distribute, with a due diligence report, and works out the reporting deadlines of the EU Cyber Resilience Act. Use it on your development site: it reads the files of the plugin or theme you pick, it does not audit the site.', 'cra-kit' ); ?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: link to the templates on GitHub */
					esc_html__( 'Templates for user notices, the disclosure policy and the ENISA reporting form: %s. Not legal advice.', 'cra-kit' ),
					'<a href="' . esc_url( 'https://github.com/fernandotellado/cra-kit' ) . '" target="_blank" rel="noopener">' . esc_html__( 'CRA Kit on GitHub', 'cra-kit' ) . '</a>'
				);
				?>
			</p>

			<?php if ( is_string( $notice ) && '' !== self::notice_text( $notice ) ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( self::notice_text( $notice ) ); ?></p></div>
			<?php endif; ?>

			<?php
			if ( is_array( $result ) && ! empty( $result['outputs'] ) ) {
				$this->render_result( $result );
			}
			$this->render_sbom_form();
			$this->render_deadlines();
			?>
		</div>
		<?php
	}

	/**
	 * The last result of the current user.
	 *
	 * @param array<string,mixed> $result Stored result.
	 */
	private function render_result( array $result ): void {
		$labels = array(
			'cdx'  => __( 'Download CycloneDX', 'cra-kit' ),
			'spdx' => __( 'Download SPDX', 'cra-kit' ),
			'md'   => __( 'Download report', 'cra-kit' ),
		);
		?>
		<div id="ayudawp-crakit-result" class="ayudawp-crakit-box">
			<h2>
				<?php
				printf(
					/* translators: 1: plugin or theme name, 2: version */
					esc_html__( 'Result for %1$s %2$s', 'cra-kit' ),
					esc_html( (string) $result['name'] ),
					esc_html( (string) $result['version'] )
				);
				?>
			</h2>
			<p>
				<?php
				printf(
					/* translators: 1: number of components, 2: high findings, 3: medium findings, 4: informative findings */
					esc_html__( '%1$d components identified. Findings: %2$d high, %3$d medium, %4$d informative.', 'cra-kit' ),
					(int) $result['components'],
					(int) $result['levels']['high'],
					(int) $result['levels']['medium'],
					(int) $result['levels']['info']
				);
				echo ' ';
				esc_html_e( 'The result is kept for one hour.', 'cra-kit' );
				?>
			</p>
			<p class="ayudawp-crakit-actions">
				<?php foreach ( $labels as $key => $label ) : ?>
					<?php
					if ( ! isset( $result['outputs'][ $key ] ) ) {
						continue;
					}
					$url = wp_nonce_url(
						add_query_arg(
							array(
								'action'              => 'ayudawp_crakit_download',
								'ayudawp_crakit_file' => $key,
							),
							admin_url( 'admin-post.php' )
						),
						'ayudawp_crakit_download'
					);
					?>
					<a class="button button-primary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ayudawp_crakit_clear">
				<?php wp_nonce_field( 'ayudawp_crakit_clear', 'ayudawp_crakit_nonce' ); ?>
				<?php submit_button( __( 'Discard result', 'cra-kit' ), 'secondary small', 'submit', false ); ?>
			</form>

			<?php if ( isset( $result['outputs']['md'] ) ) : ?>
				<?php require_once AYUDAWP_CRAKIT_DIR . 'includes/class-ayudawp-crakit-markdown.php'; ?>
				<div class="ayudawp-crakit-report">
					<?php echo wp_kses( Markdown::to_html( (string) $result['outputs']['md'] ), Markdown::allowed_html() ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Form to generate the SBOM.
	 */
	private function render_sbom_form(): void {
		$targets = self::targets();
		$last    = self::last_options();
		$has_zip = class_exists( '\ZipArchive' );
		?>
		<div id="ayudawp-crakit-sbom" class="ayudawp-crakit-box">
			<h2><?php esc_html_e( 'Component list (SBOM)', 'cra-kit' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="ayudawp_crakit_scan">
				<?php wp_nonce_field( 'ayudawp_crakit_scan', 'ayudawp_crakit_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'What to analyse', 'cra-kit' ); ?></th>
						<td>
							<fieldset>
								<p>
									<label>
										<input type="radio" name="ayudawp_crakit_source" value="installed" checked>
										<?php esc_html_e( 'An installed plugin or theme', 'cra-kit' ); ?>
									</label>
								</p>
								<p>
									<label class="screen-reader-text" for="ayudawp-crakit-target"><?php esc_html_e( 'Plugin or theme', 'cra-kit' ); ?></label>
									<select name="ayudawp_crakit_target" id="ayudawp-crakit-target">
										<option value=""><?php esc_html_e( 'Choose one', 'cra-kit' ); ?></option>
										<optgroup label="<?php esc_attr_e( 'Plugins', 'cra-kit' ); ?>">
											<?php foreach ( $targets['plugins'] as $value => $name ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $last['target'], $value ); ?>><?php echo esc_html( $name ); ?></option>
											<?php endforeach; ?>
										</optgroup>
										<optgroup label="<?php esc_attr_e( 'Themes', 'cra-kit' ); ?>">
											<?php foreach ( $targets['themes'] as $value => $name ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $last['target'], $value ); ?>><?php echo esc_html( $name ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									</select>
								</p>
								<?php if ( $has_zip ) : ?>
									<p>
										<label>
											<input type="radio" name="ayudawp_crakit_source" value="zip">
											<?php esc_html_e( 'The zip file you distribute', 'cra-kit' ); ?>
										</label>
									</p>
									<p>
										<label class="screen-reader-text" for="ayudawp-crakit-zip"><?php esc_html_e( 'Zip file', 'cra-kit' ); ?></label>
										<input type="file" name="ayudawp_crakit_zip" id="ayudawp-crakit-zip" accept=".zip,application/zip">
									</p>
								<?php endif; ?>
								<p class="description">
									<?php esc_html_e( 'Analyse what your customers install. If your build leaves out development files, upload the release zip instead of picking the copy installed here.', 'cra-kit' ); ?>
								</p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Outputs', 'cra-kit' ); ?></th>
						<td>
							<fieldset>
								<label><input type="checkbox" name="ayudawp_crakit_formats[]" value="cyclonedx" <?php checked( in_array( 'cyclonedx', (array) $last['formats'], true ) ); ?>> CycloneDX 1.6 (JSON)</label><br>
								<label><input type="checkbox" name="ayudawp_crakit_formats[]" value="spdx" <?php checked( in_array( 'spdx', (array) $last['formats'], true ) ); ?>> SPDX 2.3 (JSON)</label><br>
								<label><input type="checkbox" name="ayudawp_crakit_formats[]" value="md" <?php checked( in_array( 'md', (array) $last['formats'], true ) ); ?>> <?php esc_html_e( 'Due diligence report (Markdown)', 'cra-kit' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-lang"><?php esc_html_e( 'Report language', 'cra-kit' ); ?></label></th>
						<td>
							<select name="ayudawp_crakit_lang" id="ayudawp-crakit-lang">
								<option value="es" <?php selected( $last['lang'], 'es' ); ?>>Español</option>
								<option value="en" <?php selected( $last['lang'], 'en' ); ?>>English</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Online check', 'cra-kit' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="ayudawp_crakit_online" value="1" <?php checked( (bool) $last['online'] ); ?>>
								<?php esc_html_e( 'Look up known vulnerabilities, latest versions and abandoned packages', 'cra-kit' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Sends only package names and versions to OSV.dev, Packagist and the npm registry. Nothing about this site is sent.', 'cra-kit' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-exclude"><?php esc_html_e( 'Folders to skip', 'cra-kit' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" name="ayudawp_crakit_exclude" id="ayudawp-crakit-exclude" value="<?php echo esc_attr( (string) $last['exclude'] ); ?>" placeholder="tests, docs">
							<p class="description"><?php esc_html_e( 'Relative to the plugin or theme folder, separated by commas.', 'cra-kit' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Generate', 'cra-kit' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Deadlines calculator.
	 */
	private function render_deadlines(): void {
		$site_tz = wp_timezone_string();
		$site_tz = '+00:00' === $site_tz ? 'UTC' : $site_tz;
		$input   = array(
			'aware'    => '',
			'type'     => 'vulnerability',
			'fix'      => '',
			'notified' => '',
			'tz'       => $site_tz,
		);
		$output  = null;
		$error   = '';

		if ( isset( $_POST['ayudawp_crakit_deadlines_nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['ayudawp_crakit_deadlines_nonce'] ) );
			if ( wp_verify_nonce( $nonce, 'ayudawp_crakit_deadlines' ) ) {
				foreach ( array( 'aware', 'fix', 'notified', 'tz' ) as $field ) {
					if ( isset( $_POST[ 'ayudawp_crakit_' . $field ] ) ) {
						$input[ $field ] = sanitize_text_field( wp_unslash( $_POST[ 'ayudawp_crakit_' . $field ] ) );
					}
				}
				$input['type'] = isset( $_POST['ayudawp_crakit_type'] ) && 'incident' === sanitize_key( wp_unslash( $_POST['ayudawp_crakit_type'] ) ) ? 'incident' : 'vulnerability';
				list( $output, $error ) = $this->compute_deadlines( $input );
			}
		}
		?>
		<div id="ayudawp-crakit-deadlines" class="ayudawp-crakit-box">
			<h2><?php esc_html_e( 'Reporting deadlines', 'cra-kit' ); ?></h2>
			<p><?php esc_html_e( 'Article 14 deadlines from the moment you became aware of an actively exploited vulnerability or a severe incident. The ENISA platform asks for dates in UTC.', 'cra-kit' ); ?></p>

			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<?php
			if ( is_array( $output ) ) {
				$this->render_deadlines_table( $output );
			}
			?>

			<form method="post" action="<?php echo esc_url( self::page_url( 'ayudawp-crakit-deadlines' ) ); ?>">
				<?php wp_nonce_field( 'ayudawp_crakit_deadlines', 'ayudawp_crakit_deadlines_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ayudawp-crakit-type"><?php esc_html_e( 'Type', 'cra-kit' ); ?></label></th>
						<td>
							<select name="ayudawp_crakit_type" id="ayudawp-crakit-type">
								<option value="vulnerability" <?php selected( $input['type'], 'vulnerability' ); ?>><?php esc_html_e( 'Actively exploited vulnerability', 'cra-kit' ); ?></option>
								<option value="incident" <?php selected( $input['type'], 'incident' ); ?>><?php esc_html_e( 'Severe incident', 'cra-kit' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-aware"><?php esc_html_e( 'When you became aware', 'cra-kit' ); ?></label></th>
						<td><input type="datetime-local" name="ayudawp_crakit_aware" id="ayudawp-crakit-aware" value="<?php echo esc_attr( $input['aware'] ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-fix"><?php esc_html_e( 'Fix or mitigation available', 'cra-kit' ); ?></label></th>
						<td>
							<input type="datetime-local" name="ayudawp_crakit_fix" id="ayudawp-crakit-fix" value="<?php echo esc_attr( $input['fix'] ); ?>">
							<p class="description"><?php esc_html_e( 'Vulnerabilities only. Optional.', 'cra-kit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-notified"><?php esc_html_e( '72 h notification sent', 'cra-kit' ); ?></label></th>
						<td>
							<input type="datetime-local" name="ayudawp_crakit_notified" id="ayudawp-crakit-notified" value="<?php echo esc_attr( $input['notified'] ); ?>">
							<p class="description"><?php esc_html_e( 'Severe incidents only. Optional.', 'cra-kit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ayudawp-crakit-tz"><?php esc_html_e( 'Time zone of these dates', 'cra-kit' ); ?></label></th>
						<td>
							<select name="ayudawp_crakit_tz" id="ayudawp-crakit-tz">
								<?php foreach ( self::time_zones( $site_tz ) as $zone ) : ?>
									<option value="<?php echo esc_attr( $zone ); ?>" <?php selected( $input['tz'], $zone ); ?>><?php echo esc_html( $zone ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Work out deadlines', 'cra-kit' ), 'secondary' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Valid time zones: identifiers, UTC and the site's own setting.
	 *
	 * @return string[]
	 */
	private static function time_zones( string $site_tz ): array {
		$zones = timezone_identifiers_list();
		if ( ! in_array( $site_tz, $zones, true ) ) {
			array_unshift( $zones, $site_tz );
		}
		return $zones;
	}

	/**
	 * Validates the form and computes the deadlines.
	 *
	 * @param array<string,string> $input Sanitised form values.
	 * @return array{0:array<string,mixed>|null,1:string} Output and error message.
	 */
	private function compute_deadlines( array $input ): array {
		require_once AYUDAWP_CRAKIT_DIR . 'includes/class-ayudawp-crakit-deadlines.php';

		if ( ! in_array( $input['tz'], self::time_zones( wp_timezone_string() ), true ) && 'UTC' !== $input['tz'] ) {
			return array( null, __( 'Unknown time zone.', 'cra-kit' ) );
		}
		try {
			$tz = new \DateTimeZone( $input['tz'] );
		} catch ( \Exception $e ) {
			return array( null, __( 'Unknown time zone.', 'cra-kit' ) );
		}

		$dates = array();
		foreach ( array( 'aware', 'fix', 'notified' ) as $field ) {
			$dates[ $field ] = null;
			if ( '' === $input[ $field ] ) {
				continue;
			}
			$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $input[ $field ], $tz );
			if ( false === $date ) {
				return array( null, __( 'One of the dates is not valid.', 'cra-kit' ) );
			}
			$dates[ $field ] = $date;
		}
		if ( null === $dates['aware'] ) {
			return array( null, __( 'Enter when you became aware.', 'cra-kit' ) );
		}

		$result         = Deadlines::compute( $dates['aware'], $input['type'], $dates['fix'], $dates['notified'] );
		$result['tz']   = $tz;
		$result['type'] = $input['type'];
		return array( $result, '' );
	}

	/**
	 * Deadlines table.
	 *
	 * @param array<string,mixed> $output Computed deadlines.
	 */
	private function render_deadlines_table( array $output ): void {
		$labels = array(
			'aware'               => __( 'Awareness', 'cra-kit' ),
			'early'               => __( 'Early warning (24 h)', 'cra-kit' ),
			'notification'        => __( 'Notification (72 h)', 'cra-kit' ),
			'final_vulnerability' => __( 'Final report (14 days after the fix)', 'cra-kit' ),
			'final_incident'      => __( 'Final report (one month after the 72 h notification)', 'cra-kit' ),
		);
		$notes  = array(
			'pending_fix'          => __( 'Add when the fix or mitigation became available to work out the final report.', 'cra-kit' ),
			'assumed_notification' => __( 'The final report is worked out as if the notification went out when the 72 hours ran out. Add the real date for the exact figure.', 'cra-kit' ),
		);
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$utc    = new \DateTimeZone( 'UTC' );
		$tz     = $output['tz'];
		?>
		<table class="widefat striped ayudawp-crakit-deadlines">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Milestone', 'cra-kit' ); ?></th>
					<th>UTC</th>
					<th><?php echo esc_html( $tz->getName() ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $output['rows'] as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $labels[ $row['key'] ] ); ?></td>
						<td><?php echo esc_html( wp_date( $format, $row['date']->getTimestamp(), $utc ) ); ?></td>
						<td><?php echo esc_html( wp_date( $format, $row['date']->getTimestamp(), $tz ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( '' !== $output['note'] ) : ?>
			<p><?php echo esc_html( $notes[ $output['note'] ] ); ?></p>
		<?php endif; ?>
		<ul class="ayudawp-crakit-notes">
			<li><?php esc_html_e( 'Deadlines run from when you became aware, not from when it happened.', 'cra-kit' ); ?></li>
			<li><?php esc_html_e( 'Also inform affected users (Article 14(8)) without waiting for the final report.', 'cra-kit' ); ?></li>
			<li><?php esc_html_e( 'Micro and small enterprises cannot be fined for missing the 24 h deadline (Article 64(10)), but they can for the rest.', 'cra-kit' ); ?></li>
		</ul>
		<?php
	}
}
