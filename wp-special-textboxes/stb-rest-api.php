<?php

use JetBrains\PhpStorm\ArrayShape;

if (!defined('ABSPATH')) {
    exit;
}

include_once 'stb-tools.php';
include_once 'stb-db-tools.php';

const routeNamespace = 'stb/v7';

if (!class_exists('StbRestApi')) {
    class StbRestApi
    {
        public object $currentUser;
        public object $stbTools;
        public object $stbDbTools;

        public function __construct($currentUser)
        {
            $this->currentUser = $currentUser;
            $this->stbTools = new StbTools();
            $this->stbDbTools = new StbDbTools();
        }

        public function setAdminRoutes(): void
        {
            // ** SETTINGS ROUTE START **
            register_rest_route('stb/v7', '/admin/settings', [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'callback' => [$this, 'getSettings'],
                    'permission_callback' => [$this, 'adminAccess'],
                ], [
                    'methods' => WP_REST_Server::EDITABLE,
                    'callback' => [$this, 'setSettings'],
                    'permission_callback' => [$this, 'adminAccess'],
                ]
            ]);
            // ** SETTINGS ROUTE END **

            // ** STYLES ROUTE START **
            register_rest_route('stb/v7', '/admin/styles/(?P<filter>\d+)', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getStyles'],
                'permission_callback' => [$this, 'adminAccess'],
                'args' => [
                    'filter' => [
                        'type' => 'integer',
                        'required' => true,
                        'validate_callback' => function ($param, $request, $key) {
                            return is_integer((int)$param) && (int)$param >= 0 && (int)$param <= 2;
                        }
                    ],
                ],
            ]);
            // ** STYLES ROUTE END **

            // ** COLORS ROUTE START **
            register_rest_route('stb/v7', '/admin/colors/(?P<slug>\S+)', [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'callback' => [$this, 'getColors'],
                    'permission_callback' => [$this, 'adminAccess'],
                    'args' => [
                        'slug' => [
                            'type' => 'string',
                            'required' => true,
                            'validate_callback' => function ($param, $request, $key) {
                                return self::validateColorNames($param, $request, $key);
                            }
                        ],
                    ],
                ], [
                    'methods' => WP_REST_Server::EDITABLE,
                    'callback' => [$this, 'setColors'],
                    'permission_callback' => [$this, 'adminAccess'],
                    'args' => [
                        'slug' => [
                            'type' => 'string',
                            'required' => true,
                            'validate_callback' => function ($param, $request, $key) {
                                return preg_match('/^[\da-zA-Z\-_]+$/', $param) === 1;
                            }
                        ],
                    ],
                ], [
                    'methods' => WP_REST_Server::DELETABLE,
                    'callback' => [$this, 'deleteColors'],
                    'permission_callback' => [$this, 'adminAccess'],
                    'args' => [
                        'slug' => [
                            'type' => 'string',
                            'required' => true,
                            'validate_callback' => function ($param, $request, $key) {
                                return self::validateColorNames($param, $request, $key);
                            }
                        ],
                    ],
                ]
            ]);
            // ** COLORS ROUTE END **

            // ** THEMES ROUTE START **
            register_rest_route('stb/v7', '/admin/themes', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getThemesInfo'],
                'permission_callback' => [$this, 'adminAccess'],
            ]);

            register_rest_route('stb/v7', '/admin/themes/new', [
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => [$this, 'createTheme'],
                'permission_callback' => [$this, 'adminAccess'],
            ]);

            register_rest_route('stb/v7', '/admin/themes/(?P<slug>\S+)', [
                [
                    'methods' => 'POST',
                    'callback' => [$this, 'activateTheme'],
                    'permission_callback' => [$this, 'adminAccess'],
                    'args' => [
                        'slug' => [
                            'type' => 'string',
                            'required' => true,
                            'validate_callback' => function ($param, $request, $key) {
                                return self::validateThemeName($param, $request, $key);
                            }
                        ],
                    ],
                ],
                [
                    'methods' => 'PUT',
                    'callback' => [$this, 'updateTheme'],
                    'permission_callback' => [$this, 'adminAccess'],
                    'args' => [
                        'slug' => [
                            'type' => 'string',
                            'required' => true,
                            'validate_callback' => function ($param, $request, $key) {
                                return true;
                            }
                        ],
                    ],
                ],
            ]);
            // ** THEMES ROUTE END **

            // ** SYSINFO ROUTE START **
            register_rest_route('stb/v7', '/admin/sysinfo', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getSysInfo'],
                'permission_callback' => [$this, 'adminAccess'],
            ]);
            // ** SYSINFO ROUTE END **

            // ** LOCALIZATION ROUTE START **
            register_rest_route('stb/v7', '/admin/locale', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getLocaleStrings'],
                'permission_callback' => [$this, 'adminAccess'],
            ]);
            // ** LOCALIZATION ROUTE END **

            // ** CLIENT SIDE THEME REQUEST START **
            register_rest_route('stb/v7', '/theme/(?P<slug>\S+)', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getTheme'],
                'permission_callback' => '__return_true',
                'args' => [
                    'slug' => [
                        'type' => 'string',
                        'required' => true,
                        'validate_callback' => function ($param, $request, $key) {
                            return self::validateThemeName($param, $request, $key);
                        }
                    ],
                ],
            ]);
            // ** CLIENT SIDE THEME REQUEST END **
        }

        private function getCurrentSettings(): array
        {
            return get_option('SpecialTextBoxesAdminSettings', false);
        }

        public function adminAccess($request): bool
        {
            return current_user_can('manage_options');
        }

        public function validateThemeName($param, $request, $key): bool
        {
            $themes = $this->stbDbTools->getThemesNames();
            return in_array($param, $themes);
        }

        public function validateColorNames($param, $request, $key): bool
        {
            $names = $this->stbDbTools->getColorsNames();
            return in_array($param, $names);
        }

        public function getSettings($data): WP_REST_Response
        {
            $settings = $this->stbTools->getSettings();
            if (!$settings) {
                $options = get_option('SpecialTextBoxesAdminOptions', false);
                if (!$options) {
                    require_once 'stb-default-themes.php';
                    $stbDefaultThemes = new StbDefaultThemes();
                    $settings = $stbDefaultThemes->getTheme('stb-dark')['settings'];
                } else {
                    $settings = $this->stbTools->convertOptions($options);
                }
            }
            return new WP_REST_Response(['settings' => $settings], 200);
        }

        public function setSettings(WP_REST_Request $request): WP_REST_Response
        {
            include_once 'stb-styles.php';
            $settings = $request->get_json_params();
            if (!$settings) {
                return new WP_REST_Response(['success' => false], 500);
            } else {
                update_option('SpecialTextBoxesAdminSettings', $settings, true);
                $colors = $this->stbDbTools->getCurrentColors();
                $stbStyles = new StbStyles($settings, $colors);
                $written = $stbStyles->writeStyles(true, false, true, true);
                return new WP_REST_Response(['success' => true, 'data' => $settings, 'written' => $written], 200);
            }
        }

        public function getStyles(WP_REST_Request $request): WP_REST_Response
        {
            $filter = (int)$request['filter'];
            $sqlFilter = $filter === 0 ? NULL : $filter - 1;
            $data = $this->stbDbTools->getCurrentColors($sqlFilter);
            return new WP_REST_Response(['data' => $data], 200);
        }

        public function getColors(WP_REST_Request $request): WP_REST_Response
        {
            $slug = (string)$request['slug'];
            $data = $this->stbDbTools->getColor($slug);

            return count($data)
                ? new WP_REST_Response(['result' => 'ok', 'data' => $data], 200)
                : new WP_REST_Response(['result' => 'error'], 500);
        }

        public function setColors(WP_REST_Request $request): WP_REST_Response
        {
            include_once 'stb-styles.php';

            global $wpdb;

            $sTable = $wpdb->prefix . "stb_stylez";

            $slug = (string)$request['slug'];
            $colorSet = $request->get_json_params();

            $result = $wpdb->replace($sTable, [
                'slug' => $slug,
                'stbType' => $colorSet['type'],
                'caption' => $colorSet['caption'],
                'colors' => serialize($colorSet['colors']),
                'trash' => (int)$colorSet['trash']
            ], ['%s', '%s', '%s', '%s', '%d']);

            if (!$result && $result !== 0) {
                return new WP_REST_Response(['result' => 'error'], 500);
            } else {
                $stbDbTools = new StbDbTools();
                $settings = self::getCurrentSettings();
                $colors = $stbDbTools->getCurrentColors();
                $stbStyles = new StbStyles($settings, $colors);
                $written = $stbStyles->writeStyles(true, false, true, true);
                return new WP_REST_Response(['result' => 'ok', 'completed' => $result, 'written' => $written], 200);
            }
        }

        public function deleteColors(WP_REST_Request $request): WP_REST_Response
        {
            global $wpdb;
            $sTable = $wpdb->prefix . "stb_stylez";

            $slug = (string)$request['slug'];

            $result = $wpdb->delete($sTable, ['slug' => $slug], '%s');

            if (!$result && $result !== 0) {
                return new WP_REST_Response(['result' => 'error'], 500);
            } else {
                return new WP_REST_Response(['result' => 'ok', 'deleted' => $result], 200);
            }
        }

        public function getThemesInfo(): WP_REST_Response
        {
            include_once 'stb-db-tools.php';

            $themesModel = new StbDbTools();
            $data = $themesModel->getThemesInfo();

            $settings = $this->stbTools->getSettings();
            $remoteRepoEnabled = $settings['allowRemoteThemes'];
            $remoteRepo = $settings['remoteThemesUri'] ?? '';

            if ($remoteRepoEnabled && $remoteRepo !== '') {
                $response = wp_safe_remote_get($remoteRepo . '/wp-json/stb-themes/v1/' . 'themes');
                if (is_wp_error($response)) {
                    $error_message = $response->get_error_message();
                    $error_code = $response->get_error_code();
                    $mess = "Error: $error_message (Code: $error_code)";
                    return new WP_REST_Response(['data' => $data, 'message' => $mess], 200);
                } else {
                    $remoteData = wp_remote_retrieve_body($response);
                    $parsedData = json_decode($remoteData, true);
                    return new WP_REST_Response(['data' => $data, 'remoteData' => $parsedData], 200);
                }
            } else {
                return new WP_REST_Response(['data' => $data], 200);
            }
        }

        #[ArrayShape(['themeStyles' => "mixed", 'colors' => "array", 'settings' => "mixed"])] private function getThemeProps(string $slug): array
        {
            include_once 'stb-db-tools.php';
            $themeModel = new StbDbTools();

            $settings = self::getCurrentSettings();
            ['styles' => $themeStyles, 'settings' => $themeSettings] = $themeModel->getTheme($slug);
            $colors = [];

            foreach ($themeStyles as $style) {
                $colors[] = [
                    'slug' => $style['slug'],
                    'type' => $style['stbType'],
                    'caption' => $style['caption'],
                    'colors' => unserialize($style['colors']),
                    'trash' => (int)$style['trash']
                ];
            }

            $themeSettings['allowRemoteThemes'] = $settings['allowRemoteThemes'];
            $themeSettings['remoteThemesUri'] = $settings['remoteThemesUri'];
            $themeSettings['deleteOptions'] = $settings['deleteOptions'];
            $themeSettings['deleteDB'] = $settings['deleteDB'];
            $themeSettings['cssLoading'] = $settings['cssLoading'];

            return [
                'themeStyles' => $themeStyles,
                'colors' => $colors,
                'settings' => $themeSettings,
            ];
        }

        public function createTheme(WP_REST_Request $request): WP_REST_Response
        {
            $theme = $request->get_json_params();
            $result = $this->stbDbTools->createTheme($theme);
            return new WP_REST_Response($result, 200);
        }

        public function activateTheme(WP_REST_Request $request): WP_REST_Response
        {
            include_once 'stb-styles.php';

            $slug = (string)$request['slug'];

            [
                'themeStyles' => $themeStyles,
                'settings' => $themeSettings,
                'colors' => $colors
            ] = self::getThemeProps($slug);

            $stbStyles = new StbStyles($themeSettings, $colors);
            $written = $stbStyles->writeStyles(true, false, true, true);

            $this->stbDbTools->updateStyles($themeStyles);
            update_option('SpecialTextBoxesAdminSettings', $themeSettings, true);
            $responseData = ['result' => 'ok', 'data' => $slug, 'written' => $written];

            return new WP_REST_Response($responseData, 200);
        }

        public function updateTheme(WP_REST_Request $request): WP_REST_Response
        {
            $slug = (string)$request['slug'];

            $settings = $this->stbTools->getSettings();
            $remoteRepo = $settings['remoteThemesUri'] ?? '';

            if ($remoteRepo !== '') {
                $response = wp_remote_get($remoteRepo . '/wp-json/stb-themes/v1/' . 'themes/' . $slug);
                if (is_wp_error($response)) {
                    $error_message = $response->get_error_message();
                    $error_code = $response->get_error_code();
                    $mess = "Error: $error_message (Code: $error_code)";
                    return new WP_REST_Response(['message' => $mess], 500);
                } else {
                    $remoteData = wp_remote_retrieve_body($response);
                    $parsedData = json_decode($remoteData, true);
                    $result = $this->stbDbTools->updateTheme($parsedData);
                    return new WP_REST_Response(['data' => $result], 200);
                }
            } else {
                return new WP_REST_Response(['message' => 'Remote repository is not enabled'], 200);
            }
        }

        public function getTheme(WP_REST_Request $request): WP_REST_Response
        {
            $slug = (string)$request['slug'];
            ['colors' => $colors, 'settings' => $themeSettings] = self::getThemeProps($slug);

            return new WP_REST_Response(['result' => 'ok', 'data' => ['colors' => $colors, 'settings' => $themeSettings]], 200);
        }

        public function getSysInfo(): WP_REST_Response
        {
            global $wpdb;

            $row = $wpdb->get_row('SELECT VERSION() AS ver', ARRAY_A);
            $sqlVersion = $row['ver'];
            $mem = ini_get('memory_limit');
            return new WP_REST_Response(['data' => [
                'version' => STB_VERSION,
                'dbVersion' => STB_DB_VERSION,
                'phpVersion' => PHP_VERSION,
                'sqlVersion' => $sqlVersion,
                'memoryLimit' => $mem,
                'wpMemoryLimit' => WP_MEMORY_LIMIT,
                'wpMemoryLimitMax' => WP_MAX_MEMORY_LIMIT,
            ]], 200);
        }

        public function getLocaleStrings(): WP_REST_Response
        {
            require_once 'stb-locales.php';
            $localizer = new StbLocales();

            return new WP_REST_Response(['result' => 'ok', 'data' => $localizer->getLocales()], 200);
        }
    }
}
