<?php
// [HTTP method, pattern, 'Controller@action', access]
// access: null = public | true = any logged-in user | ['role', ...] = restricted
$A = ['admin']; $O = ['organizer']; $AO = ['admin', 'organizer']; $P = ['participant'];

return [
    // ---- Public ----
    ['GET',  '/',                         'EventController@index',   null],
    ['GET',  '/events',                   'EventController@index',   null],
    ['GET',  '/events/{id}',              'EventController@show',    null],
    ['GET',  '/events/{id}/calendar', 'EventController@calendar', null],
    ['GET',  '/login',                    'AuthController@loginForm', null],
    ['POST', '/login',                    'AuthController@login',    null],
    ['GET',  '/register',                 'AuthController@registerForm', null],
    ['POST', '/register',                 'AuthController@register', null],
    ['POST', '/logout',                   'AuthController@logout',   true],
    ['GET',  '/forgot',                   'PasswordController@forgotForm', null],
    ['POST', '/forgot',                   'PasswordController@forgot', null],
    ['GET',  '/reset',                    'PasswordController@resetForm', null],
    ['POST', '/reset',                    'PasswordController@reset', null],
    ['GET',  '/notifications',            'NotificationController@index', true],
    ['GET',  '/dashboard',                'AuthController@dashboard', true],

    // ---- Any logged-in user ----
    ['GET',  '/profile',                  'ProfileController@edit',     true],
    ['POST', '/profile',                  'ProfileController@update',   true],
    ['GET',  '/profile/password',         'ProfileController@passwordForm', true],
    ['POST', '/profile/password',         'ProfileController@password', true],

    // ---- Participant ----
    ['POST', '/events/{id}/feedback',     'EventController@feedback', $P],
    ['POST', '/events/{id}/register',     'RegistrationController@register', $P],
    ['GET',  '/my/registrations',         'RegistrationController@mine',     $P],
    ['POST', '/my/registrations/{id}/cancel', 'RegistrationController@cancel', $P],

    ['GET',  '/my/registrations/{id}/ticket', 'RegistrationController@ticket', $P],

    // ---- Organizer + Admin: event management (ownership enforced in controller) ----
    ['GET',  '/manage/dashboard',         'ManageController@dashboard',    $O],
    ['GET',  '/manage/events',            'ManageController@events',       $AO],
    ['GET',  '/manage/events/create',     'ManageController@create',       $AO],
    ['POST', '/manage/events',            'ManageController@store',        $AO],
    ['GET',  '/manage/events/{id}/edit',  'ManageController@edit',         $AO],
    ['POST', '/manage/events/{id}',       'ManageController@update',       $AO],
    ['POST', '/manage/events/{id}/publish',   'ManageController@publish',   $AO],
    ['POST', '/manage/events/{id}/unpublish', 'ManageController@unpublish', $AO],
    ['POST', '/manage/events/{id}/cancel',    'ManageController@cancel',    $AO],
    ['GET',  '/manage/events/{id}/participants', 'ManageController@participants', $AO],
    ['POST', '/manage/registrations/{id}/attendance', 'ManageController@attendance', $AO],
    ['POST', '/manage/events/{id}/attendance-bulk',   'ManageController@attendanceBulk', $AO],
    ['POST', '/manage/events/{id}/checkin',   'ManageController@checkin', $AO],
    ['GET',  '/manage/events/{id}/report',    'ManageController@report',    $AO],
    ['GET',  '/manage/events/{id}/export',    'ManageController@export',    $AO],

    // ---- Admin ----
    ['GET',  '/admin/dashboard',          'AdminController@dashboard',  $A],
    ['GET',  '/admin/users',              'AdminController@users',      $A],
    ['GET',  '/admin/users/create',       'AdminController@userCreate', $A],
    ['POST', '/admin/users',              'AdminController@userStore',  $A],
    ['GET',  '/admin/users/{id}/edit',    'AdminController@userEdit',   $A],
    ['POST', '/admin/users/{id}',         'AdminController@userUpdate', $A],
    ['POST', '/admin/users/{id}/toggle',  'AdminController@userToggle', $A],
    ['POST', '/admin/users/{id}/unlock',  'AdminController@userUnlock', $A],
    ['GET',  '/admin/categories',         'AdminController@categories', $A],
    ['POST', '/admin/categories',         'AdminController@categoryStore', $A],
    ['POST', '/admin/categories/{id}',    'AdminController@categoryUpdate', $A],
    ['POST', '/admin/categories/{id}/delete', 'AdminController@categoryDelete', $A],
    ['GET',  '/admin/registrations',      'AdminController@registrations', $A],
    ['POST', '/admin/registrations/{id}/cancel', 'AdminController@registrationCancel', $A],
    ['GET',  '/admin/attendance',         'AdminController@attendance', $A],
    ['GET',  '/admin/reports',            'AdminController@reports',    $A],
    ['GET',  '/admin/reports/export',     'AdminController@reportsExport', $A],
    ['GET',  '/admin/audit',              'AdminController@audit',      $A],
];
