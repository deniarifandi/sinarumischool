<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

    $routes->get('login', 'Auth::login');
    $routes->post('auth/loginauth', 'Auth::loginAuth');
    $routes->get('logout', 'Auth::logout');


    $routes->group('division', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'DivisionController::index');
        $routes->get('create', 'DivisionController::create');
        $routes->get('edit/(:num)', 'DivisionController::edit/$1');
        $routes->post('save', 'DivisionController::save');
        $routes->post('save/(:num)', 'DivisionController::save/$1'); // <-- ADD THIS
        $routes->post('delete/(:num)', 'DivisionController::delete/$1');
    });

    $routes->group('users', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'UserController::index');
        $routes->get('deleted', 'UserController::deleted');
        $routes->post('restore/(:num)', 'UserController::restore/$1', ['filter' => 'csrf']);
        $routes->get('create', 'UserController::create');
        $routes->get('edit/(:num)', 'UserController::edit/$1');
        $routes->get('print/(:num)', 'UserController::printDetail/$1');
        $routes->post('save', 'UserController::save');
        $routes->post('save/(:num)', 'UserController::save/$1');
        $routes->post('delete/(:num)', 'UserController::delete/$1');

        $routes->get('dashboard','UserController::dashboard');

        //roles
        $routes->get('role/(:num)', 'UserController::editRole/$1');
        $routes->post('role/(:num)', 'UserController::updateRole/$1');
        //divisions
        $routes->get('division/(:num)', 'UserController::editDivision/$1');
        $routes->post('division/(:num)', 'UserController::updateDivision/$1');

        $routes->post('position/(:num)', 'UserController::updatePosition/$1');
    });

    $routes->get('positions', 'PositionController::index');
    $routes->post('positions/save', 'PositionController::save');
    $routes->post('positions/save/(:num)', 'PositionController::save/$1');
    $routes->post('positions/delete/(:num)', 'PositionController::delete/$1');

    $routes->group('grade', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'GradeController::index');
        $routes->get('create', 'GradeController::create');
        $routes->get('edit/(:num)', 'GradeController::edit/$1');
        $routes->post('save', 'GradeController::save');
        $routes->post('save/(:num)', 'GradeController::save/$1');
        $routes->post('delete/(:num)', 'GradeController::delete/$1');
    });

    $routes->group('subject', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'SubjectController::index');
        $routes->get('create', 'SubjectController::create');
        $routes->get('edit/(:num)', 'SubjectController::edit/$1');
        $routes->post('save', 'SubjectController::save');
        $routes->post('save/(:num)', 'SubjectController::save/$1');
        $routes->post('delete/(:num)', 'SubjectController::delete/$1');
    });


    $routes->group('student', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'StudentController::index');
        $routes->get('dashboard', 'StudentController::dashboard');

        $routes->get('create', 'StudentController::create');
        $routes->get('edit/(:num)', 'StudentController::edit/$1');
        $routes->post('save', 'StudentController::save');
        $routes->post('save/(:num)', 'StudentController::save/$1');
        $routes->post('delete/(:num)', 'StudentController::delete/$1');

        $routes->get('attendance/class/(:num)', 'StudentController::attendanceList/$1');

        $routes->get('attendance/create/(:num)', 'StudentController::createAttendance/$1');
        $routes->get('attendance/edit/(:num)/(:segment)', 'StudentController::editAttendance/$1/$2');
        
        $routes->post('attendance/save', 'StudentController::simpan');

        $routes->get('attendance/detail/(:num)/(:segment)','StudentController::attendanceDetail/$1/$2');
        $routes->get('attendance/list/class/(:num)', 'StudentController::attendanceList/$1');
        $routes->post('attendance/delete/(:num)', 'StudentController::deleteAttendanceDate/$1', ['filter' => 'csrf']);
        $routes->post('attendance/update', 'StudentController::updateAttendance');

        $routes->get('attendance/recap/(:num)', 'StudentController::attendanceRecap/$1');
        $routes->post('attendance/recap', 'StudentController::attendanceRecapResult');
        
        $routes->get('print', 'StudentController::print');

    });

    $routes->group('absence', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'StudentAbsenceController::index');
        $routes->get('create', 'StudentAbsenceController::create');
        $routes->get('edit/(:num)', 'StudentAbsenceController::edit/$1');
        $routes->post('save', 'StudentAbsenceController::save');
        $routes->post('save/(:num)', 'StudentAbsenceController::save/$1');
        $routes->post('delete/(:num)', 'StudentAbsenceController::delete/$1');
    });

    


    $routes->group('', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'Home::index');

        $routes->get('maintenance/git-pull', 'SystemMaintenance::gitPull');
        $routes->post('maintenance/git-pull', 'SystemMaintenance::runGitPull', ['filter' => 'csrf']);

        //Profile
        $routes->get('profile', 'Profile::index');
        $routes->get('profile/edit', 'Profile::form');
        $routes->post('profile/update', 'Profile::update');
        $routes->get('profile/security', 'Profile::security');
        $routes->post('profile/change-password', 'Profile::changePassword');

        //Presence
        $routes->get('presence', 'Presence::index');
        $routes->post('presence/checkin', 'Presence::checkIn');

        //report
        $routes->get('presence/full_report/(:num)/(:num)', 'Presence::full_report/$1/$2');

        $routes->get('attendance', 'Presence::attendancePage');
        
    });

    // $routes->post('attendance/data', 'Presence::attendanceData');
    $routes->get('attendance/data', 'Presence::attendanceData');
    $routes->post('attendance/store', 'Presence::storeAttendance');
    $routes->post('attendance/update-status', 'Presence::updateStatus');

    $routes->group('grade', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'GradeController::index');
        $routes->get('create', 'GradeController::create');
        $routes->get('edit/(:num)', 'GradeController::edit/$1');
        $routes->post('save', 'GradeController::save');
        $routes->post('save/(:num)', 'GradeController::save/$1');
        $routes->post('delete/(:num)', 'GradeController::delete/$1');
    });



    $routes->group('class', ['filter' => 'auth'], function ($routes) {
        $routes->get('/', 'ClassController::index');
        $routes->get('create', 'ClassController::create');
        $routes->get('edit/(:num)', 'ClassController::edit/$1');
        $routes->post('save', 'ClassController::save');
        $routes->post('save/(:num)', 'ClassController::save/$1');
        $routes->post('delete/(:num)', 'ClassController::delete/$1');
    });



    // Grades


    //CSI
    //socioemotional
    // app/Config/Routes.php

// app/Config/Routes.php

$routes->group('socioreport', ['filter' => 'auth'], function ($routes) {

    // index (grouped by class + month)
    $routes->get('/', 'SocioReportController::index');

    // import CSV (by class + month + year)
    $routes->post('import', 'SocioReportController::import');

    // print report (per class + month)
    // example: /socioreport/print/3/2026-03
    $routes->get('print/(:num)/(:segment)', 'SocioReportController::print/$1/$2');

    // delete report (per class + month)
    // example: /socioreport/delete/3/2026-03
    $routes->post('delete/(:num)/(:segment)', 'SocioReportController::deletePeriod/$1/$2');
});

$routes->group('sla', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'SlaController::index');
    $routes->get('create', 'SlaController::create');
    $routes->post('store', 'SlaController::store');
    $routes->get('edit/(:num)', 'SlaController::edit/$1');
    $routes->post('update/(:num)', 'SlaController::update/$1');
    $routes->post('delete/(:num)', 'SlaController::delete/$1');
    $routes->get('students-by-class/(:num)', 'SlaController::studentsByClass/$1');
});



$routes->group('lessonplan', function($routes) {
    $routes->get('/', 'Lessonplan::index');
    $routes->get('(:num)', 'Lessonplan::show/$1');
    $routes->delete('(:num)', 'Lessonplan::delete/$1');

    $routes->get('create', 'Lessonplan::create');
    $routes->get('edit/(:num)', 'Lessonplan::edit/$1');
    $routes->post('store', 'Lessonplan::store');
    $routes->post('update/(:num)', 'Lessonplan::update/$1');
    $routes->get('subunits/(:num)', 'Lessonplan::getSubunits/$1');
     $routes->post('ai-fix', 'Lessonplan::aiFix'); // <-- baru

    $routes->get('assessment/(:num)', 'Lessonplan::assessment/$1');
    $routes->post('assessment/(:num)', 'Lessonplan::saveAssessment/$1');
    $routes->get('assessment/print/(:num)', 'Lessonplan::printAssessment/$1');

});
$routes->get('lessonplan/print/(:num)', 'Lessonplan::print/$1');

$routes->group('unit', function($routes) {
    $routes->get('/', 'Unit::index');
    $routes->get('create', 'Unit::create');
    $routes->get('edit/(:num)', 'Unit::edit/$1');

    $routes->post('store', 'Unit::store');
    $routes->post('update/(:num)', 'Unit::update/$1');
    $routes->post('delete/(:num)', 'Unit::delete/$1');
});

$routes->group('subunit', function($routes) {
    $routes->get('/', 'Subunit::index');
    $routes->get('create', 'Subunit::create');
    $routes->get('edit/(:num)', 'Subunit::edit/$1');

    $routes->post('store', 'Subunit::store');
    $routes->post('update/(:num)', 'Subunit::update/$1');
    $routes->post('delete/(:num)', 'Subunit::delete/$1');
});

$routes->group('journal', function($routes) {
    $routes->get('/', 'TeachingJournalController::index');
    $routes->get('create', 'TeachingJournalController::create');
    $routes->get('show/(:num)', 'TeachingJournalController::show/$1');
    $routes->get('edit/(:num)', 'TeachingJournalController::edit/$1');
    $routes->get('print/(:num)', 'TeachingJournalController::print/$1');

    // Class teacher: read-only list of journals created for a given class.
    $routes->get('class/(:num)', 'TeachingJournalController::classList/$1');
    // Class teacher: print combined recap (one or many dates) for a given class.
    $routes->get('class/(:num)/print', 'TeachingJournalController::classPrint/$1');

    $routes->post('store', 'TeachingJournalController::store');
    $routes->post('update/(:num)', 'TeachingJournalController::update/$1');
    $routes->post('delete/(:num)', 'TeachingJournalController::delete/$1');

    // AJAX endpoints
    $routes->get('classes', 'TeachingJournalController::classes');
    $routes->get('units', 'TeachingJournalController::units');
    $routes->get('subunits', 'TeachingJournalController::subunits');
});


$routes->group('outcome', function($routes) {
    $routes->get('/', 'Outcome::index');
    $routes->get('create', 'Outcome::create');
    $routes->get('edit/(:num)', 'Outcome::edit/$1');
    $routes->get('units', 'Outcome::units');
    $routes->get('subunits', 'Outcome::subunits');

    $routes->post('store', 'Outcome::store');
    $routes->post('update/(:num)', 'Outcome::update/$1');
    $routes->post('delete/(:num)', 'Outcome::delete/$1');
});

$routes->group('objective', function($routes) {
    $routes->get('/', 'Objective::index');
    $routes->get('create', 'Objective::create');
    $routes->get('edit/(:num)', 'Objective::edit/$1');

    $routes->post('store', 'Objective::store');
    $routes->post('update/(:num)', 'Objective::update/$1');
    $routes->post('delete/(:num)', 'Objective::delete/$1');
});



// routes.php
$routes->group('roles', function($routes) {
    $routes->get('/', 'Role::index');
    $routes->get('create', 'Role::create');
    $routes->get('edit/(:num)', 'Role::edit/$1');
    $routes->post('save', 'Role::save');
    $routes->post('save/(:num)', 'Role::save/$1');
    $routes->post('delete/(:num)', 'Role::delete/$1');
});

// $routes->group('user-subject', function($routes) {
//     $routes->get('/', 'UserSubject::index');
//     $routes->get('create', 'UserSubject::create');   // show form
//     $routes->post('store', 'UserSubject::store');
//     $routes->post('delete/(:num)', 'UserSubject::delete/$1');
//     $routes->get('assign/(:num)', 'UserSubject::assign/$1');
//     $routes->post('store', 'UserSubject::store');
// });


//REKAPP

$routes->group('rekap', ['filter' => 'auth'], function ($routes) {
      $routes->get('/', 'RekapController::index');

    $routes->get('create', 'RekapController::create');
    $routes->get('edit/(:num)', 'RekapController::edit/$1');

    $routes->post('save', 'RekapController::save');
    $routes->post('save/(:num)', 'RekapController::save/$1');

    $routes->get('print','RekapController::print');

    $routes->get('printcomplete','RekapController::printComplete');
        $routes->post('update-attendance','RekapController::updateAttendance');
    });

$routes->get('user-subject', 'UserSubjectController::index');

$routes->get(
    'user-subject/edit/(:num)',
    'UserSubjectController::edit/$1'
);

$routes->post(
    'user-subject/update/(:num)',
    'UserSubjectController::update/$1'
);


// GRADEBOOK

$routes->get('gradebook', 'GradebookController::index', ['filter' => 'auth']);
$routes->post('gradebook/save', 'GradebookController::save', ['filter' => 'auth']);
$routes->post('gradebook/objective-save', 'GradebookController::saveObjective', ['filter' => 'auth']);
$routes->post('gradebook/objective-add', 'GradebookController::addObjective', ['filter' => 'auth']);
$routes->post('gradebook/objective-delete/(:num)', 'GradebookController::deleteObjective', ['filter' => 'auth']);
$routes->get('gradebook/curriculum', 'GradebookController::curriculum', ['filter' => 'auth']);
$routes->get('gradebook/rekap', 'GradebookController::rekap', ['filter' => 'auth']);
$routes->get('gradebook/directory', 'StudentDashboardController::directory', ['filter' => 'auth']);
$routes->get('student/dashboard/(:num)', 'StudentDashboardController::dashboard/$1', ['filter' => 'auth']);
$routes->post('student/dashboard/(:num)/note', 'StudentDashboardController::saveTermNote/$1', ['filter' => ['auth', 'csrf']]);
$routes->post('student/dashboard/(:num)/note/generate', 'StudentDashboardController::generateTermNote/$1', ['filter' => ['auth', 'csrf']]);

$routes->group('lock', ['filter' => 'curriculum'], function ($routes) {
    $routes->get('terms', 'TermLockController::index');
    $routes->post('terms/(:num)/lock', 'TermLockController::lockTerm/$1');
    $routes->post('terms/(:num)/schedule/cancel', 'TermLockController::cancelScheduledLock/$1');
    $routes->post('terms/(:num)/unlock', 'TermLockController::unlockTerm/$1');
    $routes->get('terms/(:num)', 'TermLockController::termDetail/$1');
    $routes->get('terms/(:num)/manage', 'TermLockController::termManage/$1');
    $routes->post('gradebooks/(:num)/override', 'TermLockController::overrideGradebook/$1');

    // Bulk lock/unlock by grade or class (affects existing gradebooks in the term).
    $routes->post('terms/(:num)/grade/lock', 'TermLockController::lockGrade/$1');
    $routes->post('terms/(:num)/grade/unlock', 'TermLockController::unlockGrade/$1');
    $routes->post('terms/(:num)/grade/lock-all', 'TermLockController::lockAllGrades/$1');
    $routes->post('terms/(:num)/grade/unlock-all', 'TermLockController::unlockAllGrades/$1');
    $routes->post('terms/(:num)/class/lock', 'TermLockController::lockClass/$1');
    $routes->post('terms/(:num)/class/unlock', 'TermLockController::unlockClass/$1');
});

$routes->get('report-card/class/(:num)', 'ReportCardController::class/$1');
$routes->get('report-card/class/(:num)/bulk-edit', 'ReportCardController::bulkStudentEdit/$1', ['filter' => 'auth']);
$routes->post('report-card/class/(:num)/bulk-edit', 'ReportCardController::bulkStudentSave/$1', ['filter' => ['auth', 'csrf']]);
$routes->get('report-card/cover/(:num)', 'ReportCardController::cover/$1');
$routes->get('report-card/student/(:num)', 'ReportCardController::student/$1');
$routes->get('report-card/bulk-print', 'ReportCardController::bulkPrint', ['filter' => 'auth']);
$routes->get('report-card/extracurricular/(:num)', 'ReportCardController::extracurricular/$1');
$routes->post('report-card/extracurricular/(:num)/save', 'ReportCardController::saveExtracurricular/$1', ['filter' => ['auth', 'csrf']]);

$routes->get('extracurricular', 'ExtracurricularController::index', ['filter' => 'auth']);
$routes->post('extracurricular/create', 'ExtracurricularController::create', ['filter' => ['auth', 'csrf']]);
$routes->post('extracurricular/(:num)/update', 'ExtracurricularController::update/$1', ['filter' => ['auth', 'csrf']]);
$routes->post('extracurricular/(:num)/delete', 'ExtracurricularController::delete/$1', ['filter' => ['auth', 'csrf']]);



$routes->get('academic-calendar', 'AcademicCalendarController::index', ['filter' => 'auth']);
$routes->post('academic-calendar/events', 'AcademicCalendarController::save', ['filter' => ['auth', 'csrf']]);
$routes->post('academic-calendar/events/(:num)', 'AcademicCalendarController::save/$1', ['filter' => ['auth', 'csrf']]);
$routes->post('academic-calendar/events/(:num)/delete', 'AcademicCalendarController::delete/$1', ['filter' => ['auth', 'csrf']]);

$routes->group('academic-year', ['filter' => 'curriculum'], function ($routes) {
    $routes->get('/', 'AcademicYearController::index');
    $routes->post('create', 'AcademicYearController::create');
    $routes->post('(:num)/update', 'AcademicYearController::update/$1');
    $routes->post('(:num)/set-active', 'AcademicYearController::setActive/$1');

    $routes->get('(:num)', 'AcademicYearController::detail/$1');
    $routes->post('(:num)/semester/add', 'AcademicYearController::addSemester/$1');
    $routes->post('semester/(:num)/update', 'AcademicYearController::updateSemester/$1');
    $routes->post('semester/(:num)/term/add', 'AcademicYearController::addTerm/$1');
    $routes->post('term/(:num)/update', 'AcademicYearController::updateTerm/$1');
});

$routes->match(
    ['GET', 'POST'],
    'webhook/whatsapp',
    'Home::whatsappWebhook'
);
