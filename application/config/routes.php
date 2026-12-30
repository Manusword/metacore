<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'welcome';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Route rules for the Account/Tally module in subdirectory
$route['Account'] = 'account/Dashboard';
$route['Account/(:any)'] = 'account/$1';
$route['account'] = 'account/Dashboard';
$route['account/(:any)'] = 'account/$1';

// Unified Mobile App & Factory IoT Device REST API v1
$route['api/v1/health']                  = 'Api/health';
$route['api/v1/docs']                    = 'Api/docs';
$route['api/v1/mobile/dashboard']        = 'Api/mobile_dashboard';
$route['api/v1/mobile/dwm']              = 'Api/mobile_dwm';
$route['api/v1/mobile/dwm/toggle']       = 'Api/mobile_dwm_toggle';
$route['api/v1/mobile/approvals']        = 'Api/mobile_approvals';
$route['api/v1/mobile/approvals/action'] = 'Api/mobile_approvals_action';
$route['api/v1/mobile/stock']            = 'Api/mobile_stock';
$route['api/v1/mobile/production']       = 'Api/mobile_production';
$route['api/v1/mobile/qc/spool']         = 'Api/mobile_qc_spool';
$route['api/v1/mobile/dispatch/scan']    = 'Api/mobile_dispatch_scan';
$route['api/v1/mobile/attendance']       = 'Api/mobile_attendance';
$route['api/v1/iot/scale/weight']        = 'Api/iot_scale_weight';
$route['api/v1/iot/scale/latest']        = 'Api/iot_scale_latest';
$route['api/v1/iot/plc/pulse']           = 'Api/iot_plc_pulse';
$route['api/v1/iot/energy/meter']        = 'Api/iot_energy_meter';
$route['api/v1/iot/scanner/scan']        = 'Api/iot_scanner_scan';
$route['api/v1/iot/events']              = 'Api/iot_events';
$route['api/v1/trace']                   = 'Api/trace';
$route['api/v1/trace/(:any)']            = 'Api/trace/$1';



