<?php
Route::group(['middleware' => 'no_store'], function () {
    Auth::routes(['register' => false]);
    Route::get('/parent/activate/{token}', 'Auth\ParentActivationController@showActivateForm')->name('parent.activate');
    Route::post('/parent/activate/{token}', 'Auth\ParentActivationController@activate')->name('parent.activate.submit')->middleware('throttle:6,1');
});

Route::get('/privacy-policy', 'HomeController@privacy_policy')->name('privacy_policy');
Route::get('/terms-of-use', 'HomeController@terms_of_use')->name('terms_of_use');
Route::get('/sitemap.xml', function () {
    $urls = [
        route('landing.home'),
        route('landing.about'),
        route('landing.events'),
        route('landing.contact'),
        route('admissions.results'),
        route('privacy_policy'),
        route('terms_of_use'),
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $loc) {
        $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc></url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
})->name('sitemap');
Route::get('/locale/{lang}', 'HomeController@set_locale')->name('set_locale');
Route::get('/health', 'HealthCheckController@check')->name('health');
Route::get('/health/liveness', 'HealthCheckController@liveness')->name('health.liveness');
Route::get('/health/readiness', 'HealthCheckController@readiness')->name('health.readiness');
Route::get('/health/diagnostic', 'HealthCheckController@diagnostic')->name('health.diagnostic');

/* Progressive Web App (PWA) Routes */
Route::get('/manifest.json', 'PwaController@manifest')->name('pwa.manifest');
Route::get('/offline', 'PwaController@offline')->name('pwa.offline');
Route::get('/sw.js', 'PwaController@serviceWorker')->name('pwa.sw');

/* Custom Error Page URLs */
Route::get('/errors/{code}', function ($code) {
    $data = [];
    if ($code === '503' && request()->filled('reason')) {
        $data['reason'] = (string) request('reason');
    }
    return response()->view("errors.{$code}", $data, (int) $code);
})->where('code', '400|401|403|404|405|419|422|429|500|502|503|504')->name('errors.show');

/* Public Institutional School Website & Admissions Desk */
Route::get('/', 'LandingController@index')->name('landing.home');
Route::get('/about', 'LandingController@about')->name('landing.about');
Route::get('/campus-events', 'LandingController@events')->name('landing.events');
Route::get('/contact', 'LandingController@contact')->name('landing.contact');
Route::post('/contact', 'LandingController@submit_inquiry')->name('landing.submit_inquiry')->middleware('throttle:6,1');

/* New Admission & Entrance Examination Result Subsystem */
Route::get('/admissions/results', 'LandingController@entrance_results')->name('admissions.results');
Route::post('/admissions/results/search', 'LandingController@entrance_result_search')->name('admissions.results.search')->middleware('throttle:10,1');

Route::group(['middleware' => ['auth', 'no_store']], function () {
    /* PWA Push Subscription Endpoints */
    Route::post('/pwa/push/subscribe', 'PwaController@subscribe')->name('pwa.push.subscribe')->middleware('throttle:30,1');
    Route::post('/pwa/push/unsubscribe', 'PwaController@unsubscribe')->name('pwa.push.unsubscribe')->middleware('throttle:30,1');
    Route::get('/pwa/push/vapid-key', 'PwaController@vapidPublicKey')->name('pwa.push.vapid');
    Route::post('/pwa/push/test', 'PwaController@sendTestPush')->name('pwa.push.test')->middleware('throttle:6,1');

    Route::get('/home', 'HomeController@dashboard')->name('home');
    Route::get('/dashboard', 'HomeController@dashboard')->name('dashboard');

    Route::group(['prefix' => 'my_account'], function() {
        Route::get('/', 'MyAccountController@edit_profile')->name('my_account');
        Route::put('/', 'MyAccountController@update_profile')->name('my_account.update');
        Route::put('/change_password', 'MyAccountController@change_pass')->name('my_account.change_pass');
    });

    /*************** Support Team *****************/
    Route::group(['namespace' => 'SupportTeam',], function(){

        /*************** Students *****************/
        Route::group(['prefix' => 'students'], function(){
            Route::post('reset_pass/{st_id}', 'StudentRecordController@reset_pass')->name('st.reset_pass')->middleware('teamSA');
            Route::get('graduated', 'StudentRecordController@graduated')->name('students.graduated')->middleware('teamSA');
            Route::put('not_graduated/{id}', 'StudentRecordController@not_graduated')->name('st.not_graduated')->middleware('teamSA');
            Route::get('list/{class_id}', 'StudentRecordController@listByClass')->name('students.list')->middleware('teamSAT');

            /* Promotions */
            Route::post('promote_selector', 'PromotionController@selector')->name('students.promote_selector');
            Route::get('promotion/manage', 'PromotionController@manage')->name('students.promotion_manage');
            Route::delete('promotion/reset/{pid}', 'PromotionController@reset')->name('students.promotion_reset');
            Route::delete('promotion/reset_all', 'PromotionController@reset_all')->name('students.promotion_reset_all');
            Route::get('promotion/{fc?}/{fs?}/{tc?}/{ts?}', 'PromotionController@promotion')->name('students.promotion');
            Route::post('promote/{fc}/{fs}/{tc}/{ts}', 'PromotionController@promote')->name('students.promote');

        });

        /*************** Users *****************/
        Route::group(['prefix' => 'users'], function(){
            Route::post('reset_pass/{id}', 'UserController@reset_pass')->name('users.reset_pass')->middleware('super_admin');
        });

        /*************** Parents (Admin Management) *****************/
        Route::group(['prefix' => 'parents', 'middleware' => 'teamSA'], function(){
            Route::get('/', 'ParentController@index')->name('parents.index');
            Route::post('/', 'ParentController@store')->name('parents.store');
            Route::get('/{id}', 'ParentController@show')->name('parents.show');
            Route::put('/{id}', 'ParentController@update')->name('parents.update');
            Route::delete('/{id}', 'ParentController@destroy')->name('parents.destroy')->middleware('super_admin');
            Route::post('/{id}/reset_access', 'ParentController@reset_access')->name('parents.reset_access');
            Route::post('/{id}/toggle_active', 'ParentController@toggle_active')->name('parents.toggle_active');
            Route::post('/{id}/link_student', 'ParentController@link_student')->name('parents.link_student');
            Route::post('/{parent_id}/unlink_student/{student_id}', 'ParentController@unlink_student')->name('parents.unlink_student');
        });

        /*************** TimeTables *****************/
        Route::group(['prefix' => 'timetables'], function(){
            Route::get('/', 'TimeTableController@index')->name('tt.index');
            Route::get('my_timetable', 'TimeTableController@my_timetable')->name('tt.my_timetable');
            Route::get('student/{student_id}', 'TimeTableController@student_timetable')->name('tt.student_timetable');

            Route::group(['middleware' => 'teamSAT'], function() {
                Route::post('/', 'TimeTableController@store')->name('tt.store');
                Route::put('/{tt}', 'TimeTableController@update')->name('tt.update');
            });
            Route::delete('/{tt}', 'TimeTableController@delete')->name('tt.delete')->middleware('super_admin');

            /*************** TimeTable Records *****************/
            Route::group(['prefix' => 'records'], function(){

                Route::group(['middleware' => 'teamSAT'], function(){
                    Route::get('manage/{ttr}', 'TimeTableController@manage')->name('ttr.manage');
                });
                Route::group(['middleware' => 'teamSA'], function(){
                    Route::post('/', 'TimeTableController@store_record')->name('ttr.store');
                    Route::get('edit/{ttr}', 'TimeTableController@edit_record')->name('ttr.edit');
                    Route::put('/{ttr}', 'TimeTableController@update_record')->name('ttr.update');
                });

                Route::get('show/{ttr}', 'TimeTableController@show_record')->name('ttr.show');
                Route::get('print/{ttr}', 'TimeTableController@print_record')->name('ttr.print');
                Route::delete('/{ttr}', 'TimeTableController@delete_record')->name('ttr.destroy')->middleware('super_admin');

            });

            /*************** Time Slots *****************/
            Route::group(['prefix' => 'time_slots', 'middleware' => 'teamSA'], function(){
                Route::post('/', 'TimeTableController@store_time_slot')->name('ts.store');
                Route::post('/use/{ttr}', 'TimeTableController@use_time_slot')->name('ts.use');
                Route::get('edit/{ts}', 'TimeTableController@edit_time_slot')->name('ts.edit');
                Route::delete('/{ts}', 'TimeTableController@delete_time_slot')->name('ts.destroy');
                Route::put('/{ts}', 'TimeTableController@update_time_slot')->name('ts.update');
            });

        });

        /*************** Pre-Billing Fee Setup & Reports *****************/
        Route::group(['prefix' => 'payments'], function(){
            Route::get('monthly_billing', 'PaymentController@monthly_billing')->name('payments.monthly_billing');
            Route::post('generate_monthly_invoices', 'PaymentController@generate_monthly_invoices')->name('payments.generate_monthly_invoices');
            Route::get('reports', 'PaymentController@reports')->name('payments.reports');
            Route::post('select_year', 'PaymentController@select_year')->name('payments.select_year');

            // Post-setup billing routes (rebuilt in Billing domain)
            Route::get('manage/{class_id?}', '\App\Http\Controllers\Billing\AccountantBillingController@manage')->name('payments.manage');
            Route::post('select_class', '\App\Http\Controllers\Billing\AccountantBillingController@selectClass')->name('payments.select_class');
            Route::get('invoice/{id}/{year?}', '\App\Http\Controllers\Billing\AccountantBillingController@ledger')->name('payments.invoice')->where('year', '.*');
            Route::get('receipts/{id}', '\App\Http\Controllers\Billing\AccountantBillingController@legacyReceipts')->name('payments.receipts');
            Route::get('pdf_receipts/{id}', '\App\Http\Controllers\Billing\AccountantBillingController@legacyPdfReceipts')->name('payments.pdf_receipts');
            Route::delete('reset_record/{id}', '\App\Http\Controllers\Billing\AccountantBillingController@reverseEntry')->name('payments.reset_record');
            Route::post('pay_now/{id}', '\App\Http\Controllers\Billing\AccountantBillingController@recordPayment')->name('payments.pay_now');
        });

        /*************** Two-Sided Real-Time Billing Domain *****************/
        Route::group(['prefix' => 'billing', 'as' => 'billing.'], function () {
            Route::get('my-fees/{year?}', '\App\Http\Controllers\Billing\PortalBillingController@studentPortal')->name('student.portal')->where('year', '.*');
            Route::get('children-fees', '\App\Http\Controllers\Billing\PortalBillingController@parentPortal')->name('parent.portal');

            Route::get('ledger/{student}/snapshot/{year?}', '\App\Http\Controllers\Billing\AccountantBillingController@snapshot')->name('ledger.snapshot')->where('year', '.*');
            Route::get('ledger/{student}/{year?}', '\App\Http\Controllers\Billing\AccountantBillingController@ledger')->name('ledger')->where('year', '.*');

            Route::get('receipts/{receipt}/pdf', '\App\Http\Controllers\Billing\AccountantBillingController@pdfReceipt')->name('receipt.pdf');
            Route::get('receipts/{receipt}', '\App\Http\Controllers\Billing\AccountantBillingController@receipt')->name('receipt.show');

            Route::group(['prefix' => 'accountant', 'as' => 'accountant.', 'middleware' => 'teamAccount'], function () {
                Route::post('students/{student}/assign', '\App\Http\Controllers\Billing\AccountantBillingController@assignFee')->name('assign_fee');
                Route::patch('entries/{record}', '\App\Http\Controllers\Billing\AccountantBillingController@updateEntry')->name('update_entry');
                Route::post('entries/{record}/pay', '\App\Http\Controllers\Billing\AccountantBillingController@recordPayment')->name('record_payment');
                Route::post('entries/{record}/reverse', '\App\Http\Controllers\Billing\AccountantBillingController@reverseEntry')->name('reverse_entry');
            });
        });

        /*************** Pins *****************/
        Route::group(['prefix' => 'pins'], function(){
            Route::get('create', 'PinController@create')->name('pins.create');
            Route::get('/', 'PinController@index')->name('pins.index');
            Route::post('/', 'PinController@store')->name('pins.store');
            Route::get('enter/{id}', 'PinController@enter_pin')->name('pins.enter');
            Route::post('verify/{id}', 'PinController@verify')->name('pins.verify')->middleware('throttle:10,1');
            Route::delete('/', 'PinController@destroy')->name('pins.destroy');
        });

        /*************** Marks *****************/
        Route::group(['prefix' => 'marks'], function(){

           // FOR teamSA
            Route::group(['middleware' => 'teamSA'], function(){
                Route::get('batch_fix', 'MarkController@batch_fix')->name('marks.batch_fix');
                Route::put('batch_update', 'MarkController@batch_update')->name('marks.batch_update');
                Route::get('tabulation/{exam?}/{class?}/{sec_id?}', 'MarkController@tabulation')->name('marks.tabulation');
                Route::post('tabulation', 'MarkController@tabulation_select')->name('marks.tabulation_select');
                Route::get('tabulation/print/{exam}/{class}/{sec_id}', 'MarkController@print_tabulation')->name('marks.print_tabulation');
            });

            // FOR teamSAT
            Route::group(['middleware' => 'teamSAT'], function(){
                Route::get('/', 'MarkController@index')->name('marks.index');
                Route::get('manage/{exam}/{class}/{section}/{subject}', 'MarkController@manage')->name('marks.manage');
                Route::put('update/{exam}/{class}/{section}/{subject}', 'MarkController@update')->name('marks.update');
                Route::put('comment_update/{exr_id}', 'MarkController@comment_update')->name('marks.comment_update');
                Route::put('skills_update/{skill}/{exr_id}', 'MarkController@skills_update')->name('marks.skills_update');
                Route::post('selector', 'MarkController@selector')->name('marks.selector');
                Route::get('bulk/{class?}/{section?}', 'MarkController@bulk')->name('marks.bulk');
                Route::post('bulk', 'MarkController@bulk_select')->name('marks.bulk_select');
            });

            Route::get('select_year/{id}', 'MarkController@year_selector')->name('marks.year_selector');
            Route::post('select_year/{id}', 'MarkController@year_selected')->name('marks.year_select');
            Route::get('show/{id}/{year}', 'MarkController@show')->name('marks.show')->where('year', '.*');
            Route::get('print/{id}/{exam_id}/{year}', 'MarkController@print_view')->name('marks.print')->where('year', '.*');
            Route::get('pdf/{id}/{exam_id}/{year}', 'MarkController@pdf_download')->name('marks.pdf')->where('year', '.*');

        });

        Route::resource('students', 'StudentRecordController');
        Route::resource('users', 'UserController');
        Route::resource('classes', 'MyClassController', ['except' => ['create', 'show']]);
        Route::post('class-types', 'MyClassController@storeType')->name('class_types.store');
        Route::put('class-types/{id}', 'MyClassController@updateType')->name('class_types.update');
        Route::delete('class-types/{id}', 'MyClassController@destroyType')->name('class_types.destroy');
        Route::resource('sections', 'SectionController', ['except' => ['create', 'show']]);
        Route::resource('subjects', 'SubjectController', ['except' => ['create', 'show']]);
        Route::match(['put', 'patch'], 'subjects/{id}/scheme', 'SubjectController@updateScheme')->name('subjects.update_scheme');
        Route::resource('grades', 'GradeController', ['except' => ['create', 'show']]);
        Route::resource('exams', 'ExamController', ['except' => ['create', 'show']]);
        Route::put('exams/{exam}/publish', 'ExamController@publish')->name('exams.publish');
        Route::put('exams/{exam}/unpublish', 'ExamController@unpublish')->name('exams.unpublish');
        Route::get('exams/{exam}/routine', 'ExamRoutineController@index')->name('exams.routine.index');
        Route::post('exams/{exam}/routine', 'ExamRoutineController@store')->name('exams.routine.store');
        Route::put('exams/routine/{routine}', 'ExamRoutineController@update')->name('exams.routine.update');
        Route::delete('exams/routine/{routine}', 'ExamRoutineController@destroy')->name('exams.routine.destroy');
        Route::get('exams/{exam}/routine/print/{class_id?}', 'ExamRoutineController@print')->name('exams.routine.print');
        Route::resource('dorms', 'DormController', ['except' => ['create', 'show']]);
        Route::resource('payments', 'PaymentController', ['except' => ['show']]);
        Route::get('payments/{year}', 'PaymentController@show')->name('payments.show')->where('year', '.*');

        /*************** Notices & Study Materials *****************/
        Route::resource('notices', 'NoticeController');
        Route::resource('study_materials', 'StudyMaterialController', ['except' => ['show', 'edit', 'update', 'create']]);
        Route::get('study_materials/download/{id}/{file_id?}', 'StudyMaterialController@download')->name('study_materials.download');
        Route::get('study_materials/preview/{id}/{file_id?}', 'StudyMaterialController@preview')->name('study_materials.preview');

        /*************** Academic Years & Holidays (Nepal BS) *****************/
        Route::resource('academic_years', 'AcademicYearController', ['except' => ['create', 'show']]);
        Route::put('academic_years/activate/{academic_year}', 'AcademicYearController@activate')->name('academic_years.activate');
        Route::put('academic_years/close/{academic_year}', 'AcademicYearController@close')->name('academic_years.close');
        Route::put('academic_years/reopen/{academic_year}', 'AcademicYearController@reopen')->name('academic_years.reopen');

        /*************** Events & Calendar (Nepal BS) *****************/
        Route::resource('events', 'EventController');
        Route::post('events/{id}/publish', 'EventController@publish')->name('events.publish');
        Route::post('events/{id}/unpublish', 'EventController@unpublish')->name('events.unpublish');
        Route::get('calendar/events', 'EventController@calendarEvents')->name('calendar.events');

        Route::resource('holidays', 'HolidayController', ['except' => ['create', 'show', 'edit', 'update']]);

        /*************** Nepal Attendance Management (BS) *****************/
        Route::group(['middleware' => 'teamSAT'], function(){
            Route::get('attendance', 'AttendanceController@index')->name('attendance.index');
            Route::post('attendance', 'AttendanceController@store')->name('attendance.store');
            Route::post('attendance/sync', 'AttendanceController@sync')->name('attendance.sync');
            Route::get('attendance/monthly', 'AttendanceController@monthly')->name('attendance.monthly');
            Route::get('attendance/class-report', 'AttendanceController@classReport')->name('attendance.class_report');
            Route::get('attendance/sections/{class_id}', 'AttendanceController@getSections')->name('attendance.get_sections');
        });
        Route::get('attendance/student/{student_id}', 'AttendanceController@studentHistory')->name('attendance.student_history');

        Route::group(['middleware' => 'teamSA'], function(){
            Route::get('staff-attendance', 'StaffAttendanceController@index')->name('staff_attendance.index');
            Route::post('staff-attendance', 'StaffAttendanceController@store')->name('staff_attendance.store');
            Route::get('staff-attendance/monthly', 'StaffAttendanceController@monthly')->name('staff_attendance.monthly');
        });

        /*************** Library & Books Management *****************/
        Route::get('books/catalogue', 'BookController@catalogue')->name('books.catalogue');
        Route::get('books/categories', 'BookController@categories')->name('books.categories');
        Route::post('books/categories', 'BookController@storeCategory')->name('books.categories.store');
        Route::put('books/categories/{id}', 'BookController@updateCategory')->name('books.categories.update');
        Route::delete('books/categories/{id}', 'BookController@destroyCategory')->name('books.categories.destroy');

        Route::get('books/circulations', 'BookController@circulations')->name('books.circulations');
        Route::post('books/issue', 'BookController@issue')->name('books.issue');
        Route::post('books/circulations/issue', 'BookController@issue')->name('books.issue_book');
        Route::match(['post', 'put'], 'books/return/{id}', 'BookController@returnBook')->name('books.return');
        Route::match(['post', 'put'], 'books/circulations/{id}/return', 'BookController@returnBook')->name('books.return_book');

        Route::resource('books', 'BookController');

        Route::get('book_requests/my', 'BookRequestController@myRequests')->name('book_requests.my_requests');
        Route::get('book_requests', 'BookRequestController@index')->name('book_requests.index');
        Route::post('book_requests', 'BookRequestController@store')->name('book_requests.store');
        Route::match(['post', 'put'], 'book_requests/{id}/approve', 'BookRequestController@approve')->name('book_requests.approve');
        Route::match(['post', 'put'], 'book_requests/{id}/reject', 'BookRequestController@reject')->name('book_requests.reject');
        Route::match(['post', 'put'], 'book_requests/{id}/cancel', 'BookRequestController@cancel')->name('book_requests.cancel');
        Route::match(['post', 'put'], 'book_requests/{id}/issue', 'BookRequestController@issueFromRequest')->name('book_requests.issue_from_request');
        Route::match(['post', 'put'], 'book_requests/{id}/issue_from_request', 'BookRequestController@issueFromRequest');
        Route::match(['post', 'put'], 'book_requests/{id}/issue_request', 'BookRequestController@issueFromRequest')->name('book_requests.issue');

        /*************** Digital Nepal & Veda ERP Extension Modules *****************/
        /* Homework, Daily Diary & Lesson Plans */
        Route::get('homework', 'HomeworkController@index')->name('homework.index');
        Route::post('homework', 'HomeworkController@store')->name('homework.store');
        Route::get('homework/{id}', 'HomeworkController@show')->name('homework.show');
        Route::post('homework/{id}/submit', 'HomeworkController@submit')->name('homework.submit');
        Route::post('homework/submissions/{submissionId}/evaluate', 'HomeworkController@evaluate')->name('homework.evaluate');
        Route::get('homework/{id}/download', 'HomeworkController@download')->name('homework.download');
        Route::delete('homework/{id}', 'HomeworkController@destroy')->name('homework.destroy');

        Route::get('lesson-plans', 'LessonPlanController@index')->name('lesson_plans.index');
        Route::post('lesson-plans', 'LessonPlanController@store')->name('lesson_plans.store');
        Route::post('lesson-plans/{id}/status', 'LessonPlanController@updateStatus')->name('lesson_plans.status');
        Route::delete('lesson-plans/{id}', 'LessonPlanController@destroy')->name('lesson_plans.destroy');

        /* E-Learning: Online Classes, Quizzes & Discussion Forum */
        Route::get('elearning/classes', 'OnlineLearningController@classesIndex')->name('elearning.classes');
        Route::post('elearning/classes', 'OnlineLearningController@storeClass')->name('elearning.classes.store');
        Route::post('elearning/classes/{id}/status', 'OnlineLearningController@updateClassStatus')->name('elearning.classes.status');

        Route::get('elearning/quizzes', 'OnlineLearningController@quizzesIndex')->name('elearning.quizzes');
        Route::post('elearning/quizzes', 'OnlineLearningController@storeQuiz')->name('elearning.quizzes.store');
        Route::get('elearning/quizzes/{id}', 'OnlineLearningController@showQuiz')->name('elearning.quizzes.show');
        Route::post('elearning/quizzes/{id}/questions', 'OnlineLearningController@addQuestion')->name('elearning.quizzes.questions.add');
        Route::post('elearning/quizzes/{id}/toggle', 'OnlineLearningController@toggleQuizPublish')->name('elearning.quizzes.toggle');
        Route::post('elearning/quizzes/{id}/attempt', 'OnlineLearningController@attemptQuiz')->name('elearning.quizzes.attempt');

        Route::get('elearning/forum', 'OnlineLearningController@forumIndex')->name('elearning.forum');
        Route::post('elearning/forum', 'OnlineLearningController@storeThread')->name('elearning.forum.store');
        Route::post('elearning/forum/{id}/reply', 'OnlineLearningController@replyThread')->name('elearning.forum.reply');

        /* Nepal IEMIS, Curriculum & SEE Management */
        Route::get('nepal-emis', 'NepalEmisController@index')->name('nepal_emis.index');
        Route::post('nepal-emis/profile', 'NepalEmisController@updateProfile')->name('nepal_emis.profile.update');
        Route::post('nepal-emis/curriculum', 'NepalEmisController@storeCurriculum')->name('nepal_emis.curriculum.store');
        Route::post('nepal-emis/see', 'NepalEmisController@storeSeeCandidate')->name('nepal_emis.see.store');
        Route::get('nepal-emis/export-json', 'NepalEmisController@exportJson')->name('nepal_emis.export_json');

        /* Leave Management, Student Wellness, ECA & Student Groups */
        Route::get('leaves', 'LeaveRequestController@index')->name('leaves.index');
        Route::post('leaves', 'LeaveRequestController@store')->name('leaves.store');
        Route::post('leaves/{id}/review', 'LeaveRequestController@review')->name('leaves.review');

        Route::get('wellness', 'StudentWellnessController@index')->name('wellness.index');
        Route::post('wellness/logs', 'StudentWellnessController@storeLog')->name('wellness.logs.store');
        Route::post('wellness/groups', 'StudentWellnessController@storeGroup')->name('wellness.groups.store');
        Route::post('wellness/groups/{groupId}/members', 'StudentWellnessController@addGroupMember')->name('wellness.groups.add_member');

        /* Certificates, Digital Vault, Smart ID Cards & Exam Admit Cards */
        Route::get('certificates', 'CertificateDocumentController@index')->name('certificates.index');
        Route::post('certificates', 'CertificateDocumentController@storeCertificate')->name('certificates.store');
        Route::get('certificates/{id}/print', 'CertificateDocumentController@printCertificate')->name('certificates.print');
        Route::post('certificates/documents', 'CertificateDocumentController@storeDocument')->name('certificates.documents.store');
        Route::get('certificates/documents/{id}/download', 'CertificateDocumentController@downloadDocument')->name('certificates.documents.download');
        Route::get('documents/id-cards', 'CertificateDocumentController@idCards')->name('documents.id_cards');
        Route::get('documents/id-cards/pdf', 'CertificateDocumentController@generateIdCards')->name('documents.id_cards.pdf');
        Route::get('documents/id-cards/{student}/single', 'CertificateDocumentController@generateSingleIdCard')->where('student', '[0-9]+')->name('documents.id_cards.single');
        Route::get('documents/admit-cards', 'CertificateDocumentController@admitCards')->name('documents.admit_cards');
        Route::get('documents/admit-cards/pdf', 'CertificateDocumentController@admitCardsPdf')->name('documents.admit_cards.pdf');

        /* Progressive (no-refresh) smart filters for document listings */
        Route::get('documents/id-cards/filter', 'CertificateDocumentController@idCardsFilter')->name('documents.id_cards.filter');
        Route::get('documents/admit-cards/filter', 'CertificateDocumentController@admitCardsFilter')->name('documents.admit_cards.filter');

        /* Accounting Ledger, Concessions, Payroll & Inventory */
        Route::get('accounting', 'AccountingController@index')->name('accounting.index');
        Route::post('accounting/ledger', 'AccountingController@storeLedger')->name('accounting.ledger.store');
        Route::post('accounting/fiscal-years', 'AccountingController@storeFiscalYear')->name('accounting.fiscal_years.store');
        Route::post('accounting/concessions', 'AccountingController@storeConcession')->name('accounting.concessions.store');

        Route::get('payroll', 'PayrollController@index')->name('payroll.index');
        Route::post('payroll', 'PayrollController@store')->name('payroll.store');
        Route::post('payroll/{id}/mark-paid', 'PayrollController@markPaid')->name('payroll.mark_paid');
        Route::get('payroll/{id}/payslip', 'PayrollController@payslip')->name('payroll.payslip');

        Route::get('inventory', 'InventoryController@index')->name('inventory.index');
        Route::post('inventory/categories', 'InventoryController@storeCategory')->name('inventory.categories.store');
        Route::post('inventory/items', 'InventoryController@storeItem')->name('inventory.items.store');
        Route::post('inventory/transactions', 'InventoryController@storeTransaction')->name('inventory.transactions.store');

        /* Transport, Visitors, Feedback/Complaints & Hostel/Canteen */
        Route::get('transport', 'TransportController@index')->name('transport.index');
        Route::post('transport/routes', 'TransportController@storeRoute')->name('transport.routes.store');
        Route::post('transport/assign', 'TransportController@assignStudent')->name('transport.assign.store');
        Route::post('transport/attendance', 'TransportController@storeAttendance')->name('transport.attendance.store');

        Route::get('visitors', 'CampusOperationsController@visitorsIndex')->name('visitors.index');
        Route::post('visitors', 'CampusOperationsController@storeVisitor')->name('visitors.store');
        Route::post('visitors/{id}/checkout', 'CampusOperationsController@checkoutVisitor')->name('visitors.checkout');

        Route::get('feedback', 'CampusOperationsController@feedbackIndex')->name('feedback.index');
        Route::post('feedback', 'CampusOperationsController@storeFeedback')->name('feedback.store');
        Route::post('feedback/{id}/status', 'CampusOperationsController@updateFeedbackStatus')->name('feedback.status');

        Route::get('hostel-canteen', 'CampusOperationsController@hostelCanteenIndex')->name('hostel_canteen.index');
        Route::post('hostel-canteen/hostel', 'CampusOperationsController@storeHostelAllocation')->name('hostel_canteen.hostel.store');
        Route::post('hostel-canteen/lunch', 'CampusOperationsController@storeLunchLog')->name('hostel_canteen.lunch.store');

        /* Communication: Messages, Surveys & Smart Notification Logs */
        Route::get('messages', 'CommunicationController@messagesIndex')->name('messages.index');
        Route::post('messages', 'CommunicationController@sendMessage')->name('messages.send');

        Route::get('surveys', 'CommunicationController@surveysIndex')->name('surveys.index');
        Route::post('surveys', 'CommunicationController@storeSurvey')->name('surveys.store');
        Route::post('surveys/{surveyId}/respond', 'CommunicationController@submitSurveyResponse')->name('surveys.respond');

        Route::get('communications', 'CommunicationController@notificationsIndex')->name('communications.index');
        Route::post('communications/broadcast', 'CommunicationController@dispatchBroadcast')->name('communications.broadcast');

    });

    /************************ AJAX ****************************/
    Route::group(['prefix' => 'ajax'], function() {
        Route::get('get_lga/{state_id}', 'AjaxController@get_lga')->name('get_lga');
        Route::get('get_class_sections/{class_id}', 'AjaxController@get_class_sections')->name('get_class_sections');
        Route::get('get_class_subjects/{class_id}', 'AjaxController@get_class_subjects')->name('get_class_subjects');
        Route::get('search-people', 'AjaxController@searchPeople')->name('ajax.search_people');
        Route::get('search-universal', 'AjaxController@searchUniversal')->name('ajax.search_universal')->middleware('auth');
    });

});

/************************ SUPER ADMIN ****************************/
Route::group(['namespace' => 'SuperAdmin','middleware' => 'super_admin', 'prefix' => 'super_admin'], function(){

    Route::get('/settings', 'SettingController@index')->name('settings');
    Route::put('/settings', 'SettingController@update')->name('settings.update');

    // Activity & Audit Logs Dashboard, Live Feed & Export
    Route::group(['prefix' => 'audit_logs'], function(){
        Route::get('/', 'AuditLogController@index')->name('audit_logs.index');
        Route::get('/feed', 'AuditLogController@feed')->name('audit_logs.feed');
        Route::get('/export', 'AuditLogController@export')->name('audit_logs.export');
        Route::get('/{id}', 'AuditLogController@show')->name('audit_logs.show');
    });

});

/************************ LANDING PAGE & ADMISSIONS (SUPER ADMIN) ****************************/
Route::group(['namespace' => 'SupportTeam', 'middleware' => ['auth', 'super_admin'], 'prefix' => 'landing-settings'], function(){
    Route::get('/', 'LandingSettingsController@index')->name('landing_settings.index');
    Route::match(['post', 'put'], '/update', 'LandingSettingsController@update')->name('landing_settings.update');
    Route::get('/inquiries', 'LandingSettingsController@inquiries')->name('landing_settings.inquiries');
    Route::post('/inquiries/{id}/status', 'LandingSettingsController@update_inquiry_status')->name('landing_settings.inquiries.status');
    Route::delete('/inquiries/{id}', 'LandingSettingsController@destroy_inquiry')->name('landing_settings.inquiries.delete');
    Route::get('/entrance-results', 'LandingSettingsController@manage_entrance_results')->name('landing_settings.entrance_results');
    Route::post('/entrance-results/upload', 'LandingSettingsController@upload_entrance_results')->name('landing_settings.entrance_results.upload');
    Route::delete('/entrance-results/{id}', 'LandingSettingsController@destroy_entrance_result')->name('landing_settings.entrance_results.delete');
});

/************************ PARENT ****************************/
Route::group(['namespace' => 'MyParent','middleware' => 'my_parent',], function(){

    Route::get('/my_children', 'MyController@children')->name('my_children');
    Route::get('/my_children/fees', '\App\Http\Controllers\Billing\PortalBillingController@parentPortal')->name('my_children.fees');

});

/************************ NEPAL GEOGRAPHY CASCADING API ****************************/
Route::group(['middleware' => 'auth', 'prefix' => 'nepal-locations'], function () {
    Route::get('/provinces', 'NepalLocationController@provinces')->name('nepal_locations.provinces');
    Route::get('/districts', 'NepalLocationController@districts')->name('nepal_locations.districts');
    Route::get('/local-levels', 'NepalLocationController@localLevels')->name('nepal_locations.local_levels');
    Route::get('/wards', 'NepalLocationController@wards')->name('nepal_locations.wards');

    Route::get('/manage', 'SupportTeam\NepalLocationAdminController@index')->name('nepal_locations.manage');
    Route::post('/manage/{type}/{id}/toggle', 'SupportTeam\NepalLocationAdminController@toggleStatus')->name('nepal_locations.toggle');
    Route::put('/manage/{type}/{id}', 'SupportTeam\NepalLocationAdminController@update')->name('nepal_locations.update');
});
