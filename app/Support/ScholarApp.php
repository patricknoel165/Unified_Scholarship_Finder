<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

class ScholarApp
{
    private $db = null;
    private $current_user = null;

    public function __construct()
    {
        $this->before_action();
    }

    private function before_action()
    {
        date_default_timezone_set('Asia/Manila');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->current_user = $this->current_user();
    }

    private function database()
    {
        if ($this->db === null) {
            $this->db = db();
            $this->db
                ->table('scholarships')
                ->where('status', 'open')
                ->where('deadline', '<', date('Y-m-d'))
                ->update([
                    'status' => 'closed',
                    'updated_at' => $this->now(),
                ]);
        }

        return $this->db;
    }

    public function home()
    {
        if ($this->current_user) {
            $this->go($this->dashboard_path($this->current_user));
        }

        $stats = [
            'open_scholarships' => (int) $this->database()->table('scholarships')->where('status', 'open')->where_null('deleted_at')->count(),
            'providers' => (int) $this->database()->table('providers')->where('status', 'active')->count(),
            'categories' => (int) $this->database()->table('scholarship_categories')->count(),
            'applications' => (int) $this->database()->table('applications')->count(),
        ];

        $featured = $this->scholarship_list(['s.status = "open"', 's.deleted_at IS NULL'], [], 's.deadline ASC', 3);
        $categories = $this->database()
            ->table('scholarship_categories c')
            ->select('c.id AS category_id, c.*, COUNT(scm.scholarship_id) AS scholarship_count')
            ->left_join('scholarship_category_map scm', 'scm.category_id = c.id')
            ->left_join('scholarships s', 's.id = scm.scholarship_id AND s.status = "open"')
            ->group_by('c.id')
            ->order_by('c.category_name', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);

        $this->render('Home', 'home', [
            'stats' => $stats,
            'featured' => $featured,
            'categories' => $categories,
        ]);
    }

    public function public_scholarships()
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $category_id = (int) ($_GET['category_id'] ?? 0);
        $sort = (string) ($_GET['sort'] ?? 'deadline');

        $where = ['s.status = "open"', 's.deleted_at IS NULL'];
        $params = [];

        if ($q !== '') {
            $where[] = '(s.title LIKE ? OR p.provider_name LIKE ? OR s.description LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        if ($category_id > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM scholarship_category_map x WHERE x.scholarship_id = s.id AND x.category_id = ?)';
            $params[] = $category_id;
        }

        $order = $sort === 'amount' ? 's.amount DESC, s.deadline ASC' : ($sort === 'newest' ? 's.created_at DESC' : 's.deadline ASC');
        $scholarships = $this->scholarship_list($where, $params, $order, 24);

        $this->render('Scholarships', 'public_scholarships', [
            'scholarships' => $scholarships,
            'categories' => $this->categories(),
            'q' => $q,
            'category_id' => $category_id,
            'sort' => $sort,
        ]);
    }

    public function public_scholarship($id)
    {
        $scholarship = $this->scholarship((int) $id);
        if (!$scholarship || $scholarship['status'] !== 'open') {
            show_404();
            return;
        }

        $this->record_view((int) $id);
        $profile = $this->current_user && $this->current_user['role'] === 'student'
            ? $this->student_profile_for_user((int) $this->current_user['user_id'])
            : null;

        $this->render('Scholarship Details', 'public_scholarship', [
            'scholarship' => $scholarship,
            'documents' => $this->scholarship_documents((int) $id),
            'location_label' => $this->scholarship_location_label((int) $id),
            'match' => $this->match_result($profile, $scholarship),
            'saved' => $profile ? $this->is_saved((int) $profile['student_id'], (int) $id) : false,
        ]);
    }

    public function about()
    {
        $this->render('About', 'about');
    }

    public function contact()
    {
        if ($this->is_post()) {
            $this->verify_csrf();

            $name = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $message = trim((string) ($_POST['message'] ?? ''));

            if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('error', 'Please enter your name, a valid email address, and your message.');
                $this->go('contact');
            }

            try {
                $this->send_contact_email($name, $email, $message);
                $this->flash('success', 'Your message has been sent.');
            } catch (Throwable $exception) {
                error_log('Contact email failed: ' . $exception->getMessage());
                $this->flash('error', "We couldn't send your message right now. Please try again later.");
            }

            $this->go('contact');
        }

        $this->render('Contact', 'contact');
    }

    public function login()
    {
        if ($this->current_user) {
            $this->go($this->dashboard_path($this->current_user));
        }

        if ($this->is_post()) {
            $this->verify_csrf();

            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $user = $this->fetch_user('u.email = ?', [$email]);

            if ($user && $user['account_status'] !== 'banned' && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $this->database()
                    ->table('users')
                    ->where('id', (int) $user['user_id'])
                    ->update([
                        'last_login_at' => $this->now(),
                    ]);
                $this->log_action('login', 'users', (int) $user['user_id'], 'User signed in.');
                $this->flash('success', 'Welcome back.');
                $this->go($this->dashboard_path($user));
            }

            $this->flash('error', 'Invalid email or password.');
            $this->go('login');
        }

        $this->render('Login', 'login');
    }

    public function forgot_password()
    {
        if ($this->is_post()) {
            $this->verify_csrf();
            $email = trim((string) ($_POST['email'] ?? ''));

            if ($email === '') {
                $this->flash('error', 'Email address is required.');
                $this->go('forgot-password');
            }

            $user = $this->fetch_user('u.email = ?', [$email]);
            if (!$user || $user['account_status'] === 'banned') {
                $this->flash('error', 'Email address not found!');
                $this->go('forgot-password');
            }

            $otp = (string) rand(100000, 999999);
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_email'] = $email;
            $_SESSION['otp_time'] = time();
            unset($_SESSION['otp_verified']);

            try {
                $this->send_password_reset_otp_email($email, $otp);
                $_SESSION['status'] = 'An OTP has been sent to your email address. Please check your inbox and spam.';
                $this->log_action('requested password reset otp', 'users', (int) $user['user_id'], 'Password reset OTP sent.');
                $this->go('verify-otp');
            } catch (Throwable $exception) {
                error_log('Password reset OTP email failed: ' . $exception->getMessage());
                $this->clear_reset_session();
                $this->flash('error', $this->mail_failure_message($exception));
                $this->go('forgot-password');
            }
        }

        $this->render('Forgot Password', 'forgot_password');
    }

    public function verify_otp()
    {
        if (!isset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['otp_time'])) {
            $this->go('forgot-password');
        }

        $status = $_SESSION['status'] ?? null;
        unset($_SESSION['status']);

        if ($this->is_post()) {
            $this->verify_csrf();
            $entered_otp = trim((string) ($_POST['otp'] ?? ''));
            $stored_otp = (string) $_SESSION['reset_otp'];
            $otp_time = (int) $_SESSION['otp_time'];

            if (time() - $otp_time > 600) {
                unset($_SESSION['reset_otp'], $_SESSION['otp_time'], $_SESSION['otp_verified']);
                $this->render('Verify OTP', 'verify_otp', [
                    'error' => 'OTP has expired. Please request a new one.',
                    'status' => null,
                ]);
                return;
            }

            if ($entered_otp === $stored_otp) {
                $_SESSION['otp_verified'] = true;
                $this->go('reset-password');
            }

            $this->render('Verify OTP', 'verify_otp', [
                'error' => 'Invalid OTP. Please try again.',
                'status' => null,
            ]);
            return;
        }

        $this->render('Verify OTP', 'verify_otp', [
            'status' => $status,
            'error' => null,
        ]);
    }

    public function reset_password()
    {
        if (!isset($_SESSION['otp_verified'], $_SESSION['reset_email']) || $_SESSION['otp_verified'] !== true) {
            $this->go('forgot-password');
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');

            if ($password !== $confirm) {
                $this->render('Reset Password', 'reset_password', [
                    'error' => 'Passwords do not match!',
                ]);
                return;
            }

            $email = (string) $_SESSION['reset_email'];
            $user = $this->fetch_user('u.email = ?', [$email]);
            if (!$user || $user['account_status'] === 'banned') {
                $this->clear_reset_session();
                $this->go('forgot-password');
            }

            $this->database()
                ->table('users')
                ->where('email', $email)
                ->update([
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'updated_at' => $this->now(),
                ]);

            $this->log_action('reset password', 'users', (int) $user['user_id'], 'User password was reset after OTP verification.');
            $this->clear_reset_session();
            $this->flash('success', 'Your password has been updated. You can now sign in.');
            $this->go('login');
        }

        $this->render('Reset Password', 'reset_password', [
            'error' => null,
        ]);
    }

    public function register()
    {
        if ($this->current_user) {
            $this->go($this->dashboard_path($this->current_user));
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirmation'] ?? '');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('error', 'Please enter a valid email address.');
                $this->go('register');
            }

            if ($this->fetch_user('u.email = ?', [$email])) {
                $this->flash('error', 'That email is already registered.');
                $this->go('register');
            }

            if ($password !== $confirm || strlen($password) < 8) {
                $this->flash('error', 'Passwords must match and be at least 8 characters.');
                $this->go('register');
            }

            try {
                $this->start_registration_verification('student', [
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'first_name' => trim((string) ($_POST['first_name'] ?? '')),
                    'middle_name' => trim((string) ($_POST['middle_name'] ?? '')),
                    'last_name' => trim((string) ($_POST['last_name'] ?? '')),
                    'phone_number' => trim((string) ($_POST['phone_number'] ?? '')),
                    'student_id_number' => trim((string) ($_POST['student_number'] ?? '')),
                    'school_name' => trim((string) ($_POST['school_name'] ?? 'Unified University')),
                    'education_level_id' => (int) ($_POST['education_level_id'] ?? 2),
                    'course_id' => (int) ($_POST['course_id'] ?? 0) ?: null,
                    'year_level' => trim((string) ($_POST['year_level'] ?? '1st Year')),
                    'gpa' => ($_POST['gpa'] ?? '') === '' ? null : (float) $_POST['gpa'],
                    'family_income_bracket_id' => (int) ($_POST['family_income_bracket_id'] ?? 0) ?: null,
                    'profile_completed' => $this->posted_profile_completed(),
                ]);
                $this->go('verify-registration-otp');
            } catch (Throwable $exception) {
                error_log('Student registration OTP email failed: ' . $exception->getMessage());
                $this->clear_registration_session();
                $this->flash('error', $this->mail_failure_message($exception));
                $this->go('register');
            }
        }

        $this->render('Student Registration', 'register', [
            'courses' => $this->courses(),
            'education_levels' => $this->education_levels(),
            'income_brackets' => $this->income_brackets(),
        ]);
    }

    public function provider_register()
    {
        if ($this->current_user) {
            $this->go($this->dashboard_path($this->current_user));
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirmation'] ?? '');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('error', 'Please enter a valid email address.');
                $this->go('provider/register');
            }

            if ($this->fetch_user('u.email = ?', [$email])) {
                $this->flash('error', 'That email is already registered.');
                $this->go('provider/register');
            }

            if ($password !== $confirm || strlen($password) < 8) {
                $this->flash('error', 'Passwords must match and be at least 8 characters.');
                $this->go('provider/register');
            }

            try {
                $contact = trim((string) ($_POST['contact_person'] ?? ''));
                $this->start_registration_verification('provider', [
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'phone_number' => trim((string) ($_POST['phone_number'] ?? '')),
                    'provider_name' => trim((string) ($_POST['provider_name'] ?? '')),
                    'provider_type' => (string) ($_POST['provider_type'] ?? 'other'),
                    'contact_person' => $contact,
                    'website_url' => trim((string) ($_POST['website_url'] ?? '')),
                    'address' => trim((string) ($_POST['address'] ?? '')),
                    'description' => trim((string) ($_POST['description'] ?? '')),
                ]);
                $this->go('verify-registration-otp');
            } catch (Throwable $exception) {
                error_log('Provider registration OTP email failed: ' . $exception->getMessage());
                $this->clear_registration_session();
                $this->flash('error', $this->mail_failure_message($exception));
                $this->go('provider/register');
            }
        }

        $this->render('Provider Registration', 'provider_register');
    }

    public function verify_registration_otp()
    {
        if ($this->current_user) {
            $this->go($this->dashboard_path($this->current_user));
        }

        $pending = $this->pending_registration();
        if (!$pending) {
            $this->go('register');
        }

        $return_path = $pending['type'] === 'provider' ? 'provider/register' : 'register';
        $status = $_SESSION['registration_status'] ?? null;
        unset($_SESSION['registration_status']);

        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? 'verify');

            if ($action === 'resend') {
                try {
                    if ($this->fetch_user('u.email = ?', [$pending['data']['email']])) {
                        $this->clear_registration_session();
                        $this->flash('error', 'That email is already registered.');
                        $this->go($return_path);
                    }

                    $this->send_registration_otp_for_pending($pending['data']['email'], 'A new OTP has been sent to your email address.');
                    $this->go('verify-registration-otp');
                } catch (Throwable $exception) {
                    error_log('Registration OTP resend failed: ' . $exception->getMessage());
                    $this->render('Verify your email', 'verify_registration_otp', [
                        'pending_email' => $pending['data']['email'],
                        'status' => null,
                        'error' => $this->mail_failure_message($exception),
                    ]);
                    return;
                }
            }

            if (!isset($_SESSION['registration_otp'], $_SESSION['registration_otp_time'])) {
                $this->render('Verify your email', 'verify_registration_otp', [
                    'pending_email' => $pending['data']['email'],
                    'status' => null,
                    'error' => 'Please request a new OTP.',
                ]);
                return;
            }

            $entered_otp = trim((string) ($_POST['otp'] ?? ''));
            $stored_otp = (string) $_SESSION['registration_otp'];
            $otp_time = (int) $_SESSION['registration_otp_time'];

            if (time() - $otp_time > 600) {
                unset($_SESSION['registration_otp'], $_SESSION['registration_otp_time']);
                $this->render('Verify your email', 'verify_registration_otp', [
                    'pending_email' => $pending['data']['email'],
                    'status' => null,
                    'error' => 'OTP has expired. Please request a new one.',
                ]);
                return;
            }

            if ($entered_otp === $stored_otp) {
                try {
                    $result = $this->complete_pending_registration($pending);
                    $this->clear_registration_session();
                    $_SESSION['user_id'] = (int) $result['user_id'];
                    $this->flash('success', $result['message']);
                    $this->go($result['redirect']);
                } catch (Throwable $exception) {
                    error_log('Verified registration failed: ' . $exception->getMessage());
                    $this->clear_registration_session();
                    $this->flash('error', 'Registration failed. Please try again.');
                    $this->go($return_path);
                }
            }

            $this->render('Verify your email', 'verify_registration_otp', [
                'pending_email' => $pending['data']['email'],
                'status' => null,
                'error' => 'Invalid OTP. Please try again.',
            ]);
            return;
        }

        $this->render('Verify your email', 'verify_registration_otp', [
            'pending_email' => $pending['data']['email'],
            'status' => $status,
            'error' => null,
        ]);
    }

    public function logout()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
        session_start();
        $this->flash('success', 'You have been logged out.');
        $this->go('login');
    }

    public function student_dashboard()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $profile_completion = $this->profile_completion($profile);
        $student_id = (int) ($profile['student_id'] ?? 0);
        $stats = [
            'saved_count' => (int) $this->database()->table('saved_scholarships')->where('student_id', $student_id)->count(),
            'application_count' => (int) $this->database()->table('applications')->where('student_id', $student_id)->count(),
            'active_applications' => (int) $this->fetch(
                'SELECT COUNT(*) AS total FROM applications WHERE student_id = ? AND status IN ("submitted", "under_review", "shortlisted")',
                [$student_id]
            )['total'],
            'deadlines_soon' => (int) $this->database()
                ->table('scholarships')
                ->where('status', 'open')
                ->where('deadline', '>=', date('Y-m-d'))
                ->where('deadline', '<=', date('Y-m-d', strtotime('+14 days')))
                ->count(),
        ];

        $recommended = $this->scholarship_list(['s.status = "open"', 's.deleted_at IS NULL'], [], 's.deadline ASC', 12);
        foreach ($recommended as &$scholarship) {
            $scholarship['match'] = $this->match_result($profile, $scholarship);
            $scholarship['saved'] = $profile ? $this->is_saved((int) $profile['student_id'], (int) $scholarship['scholarship_id']) : false;
        }
        unset($scholarship);
        usort($recommended, static function ($a, $b) {
            return ($b['match']['percent'] <=> $a['match']['percent']) ?: strcmp((string) $a['deadline'], (string) $b['deadline']);
        });
        $recommended = array_slice($recommended, 0, 4);

        $this->render('Student Dashboard', 'student_dashboard', [
            'profile' => $profile,
            'profile_completion' => $profile_completion,
            'stats' => $stats,
            'recommended' => $recommended,
            'notifications' => $this->notifications_for_user((int) $user['user_id'], 4),
            'announcements' => $this->announcements_for('student', 3),
        ], 'student_dashboard');
    }

    public function student_profile()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);

        if ($this->is_post()) {
            $this->verify_csrf();
            $profile_completed = $this->posted_profile_completed();

            $this->with_transaction(function () use ($user, $profile_completed) {
                $this->database()
                    ->table('users')
                    ->where('id', (int) $user['user_id'])
                    ->update([
                        'first_name' => trim((string) ($_POST['first_name'] ?? '')),
                        'middle_name' => trim((string) ($_POST['middle_name'] ?? '')),
                        'last_name' => trim((string) ($_POST['last_name'] ?? '')),
                        'phone_number' => trim((string) ($_POST['phone_number'] ?? '')),
                        'updated_at' => $this->now(),
                    ]);

                $this->database()
                    ->table('student_profiles')
                    ->where('user_id', (int) $user['user_id'])
                    ->update([
                        'student_id_number' => trim((string) ($_POST['student_number'] ?? '')),
                        'birthdate' => ($_POST['birthdate'] ?? '') ?: null,
                        'gender' => (string) ($_POST['gender'] ?? 'prefer_not_to_say'),
                        'address_line' => trim((string) ($_POST['address_line'] ?? '')),
                        'city' => trim((string) ($_POST['city'] ?? '')),
                        'province' => trim((string) ($_POST['province'] ?? '')),
                        'region' => trim((string) ($_POST['region'] ?? '')),
                        'postal_code' => trim((string) ($_POST['postal_code'] ?? '')),
                        'school_name' => trim((string) ($_POST['school_name'] ?? '')),
                        'school_email' => trim((string) ($_POST['school_email'] ?? '')),
                        'education_level_id' => (int) ($_POST['education_level_id'] ?? 2),
                        'course_id' => (int) ($_POST['course_id'] ?? 0) ?: null,
                        'year_level' => trim((string) ($_POST['year_level'] ?? '')),
                        'gpa' => ($_POST['gpa'] ?? '') === '' ? null : (float) $_POST['gpa'],
                        'family_income_bracket_id' => (int) ($_POST['family_income_bracket_id'] ?? 0) ?: null,
                        'is_pwd' => isset($_POST['is_pwd']) ? 1 : 0,
                        'is_indigenous' => isset($_POST['is_indigenous']) ? 1 : 0,
                        'is_solo_parent_child' => isset($_POST['is_solo_parent_child']) ? 1 : 0,
                        'profile_completed' => $profile_completed,
                        'updated_at' => $this->now(),
                    ]);
            });

            $this->log_action('updated student profile', 'student_profiles', (int) ($profile['student_id'] ?? 0), 'Student updated matching profile.');
            $this->flash('success', 'Profile updated.');
            $this->go('student/profile');
        }

        $this->render('My Profile', 'student_profile', [
            'profile' => $profile,
            'profile_completion' => $this->profile_completion($profile),
            'courses' => $this->courses(),
            'education_levels' => $this->education_levels(),
            'income_brackets' => $this->income_brackets(),
        ], 'student_profile');
    }

    public function student_scholarships()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        [$scholarships, $filters] = $this->filtered_student_scholarships($profile);

        $this->render('Find Scholarships', 'student_scholarships', [
            'profile' => $profile,
            'scholarships' => $scholarships,
            'filters' => $filters,
            'categories' => $this->categories(),
            'courses' => $this->courses(),
        ], 'student_scholarships');
    }

    public function student_matched()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $scholarships = $this->scholarship_list(['s.status = "open"', 's.deleted_at IS NULL'], [], 's.deadline ASC', 50);

        foreach ($scholarships as &$scholarship) {
            $scholarship['match'] = $this->match_result($profile, $scholarship);
            $scholarship['saved'] = $profile ? $this->is_saved((int) $profile['student_id'], (int) $scholarship['scholarship_id']) : false;
        }
        unset($scholarship);

        usort($scholarships, static function ($a, $b) {
            return ($b['match']['percent'] <=> $a['match']['percent']) ?: strcmp((string) $a['deadline'], (string) $b['deadline']);
        });

        $this->render('Matched Scholarships', 'student_matched', [
            'profile' => $profile,
            'scholarships' => $scholarships,
            'profile_completion' => $this->profile_completion($profile),
        ], 'student_matched');
    }

    public function student_saved()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $scholarships = [];

        if ($profile) {
            $scholarships = $this->scholarship_list(
                ['EXISTS (SELECT 1 FROM saved_scholarships ss WHERE ss.scholarship_id = s.id AND ss.student_id = ?)'],
                [(int) $profile['student_id']],
                's.deadline ASC',
                50
            );
            foreach ($scholarships as &$scholarship) {
                $scholarship['match'] = $this->match_result($profile, $scholarship);
                $scholarship['saved'] = true;
            }
            unset($scholarship);
        }

        $this->render('Saved Scholarships', 'student_saved', [
            'scholarships' => $scholarships,
            'profile' => $profile,
        ], 'student_saved');
    }

    public function student_save($id)
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $scholarship = $this->scholarship((int) $id);

        if (!$profile || !$scholarship) {
            show_404();
            return;
        }

        $this->verify_csrf();
        $saved = $this->is_saved((int) $profile['student_id'], (int) $id);

        if ($saved) {
            $this->database()
                ->table('saved_scholarships')
                ->where('student_id', (int) $profile['student_id'])
                ->where('scholarship_id', (int) $id)
                ->delete();
            $this->flash('success', 'Scholarship removed from saved list.');
        } else {
            $this->database()->table('saved_scholarships')->insert([
                'student_id' => (int) $profile['student_id'],
                'scholarship_id' => (int) $id,
                'created_at' => $this->now(),
            ]);
            $this->flash('success', 'Scholarship saved.');
        }

        $this->go($this->safe_redirect('student/scholarship/' . (int) $id));
    }

    public function student_scholarship($id)
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $scholarship = $this->scholarship((int) $id);

        if (!$scholarship || !in_array($scholarship['status'], ['open', 'closed'], true)) {
            show_404();
            return;
        }

        $application = $profile
            ? $this->database()
                ->table('applications')
                ->select('id AS application_id, applications.*')
                ->where('student_id', (int) $profile['student_id'])
                ->where('scholarship_id', (int) $id)
                ->get(PDO::FETCH_ASSOC)
            : null;

        $this->record_view((int) $id);
        $this->render('Scholarship Details', 'student_scholarship', [
            'profile' => $profile,
            'scholarship' => $scholarship,
            'documents' => $this->scholarship_documents((int) $id),
            'location_label' => $this->scholarship_location_label((int) $id),
            'match' => $this->match_result($profile, $scholarship),
            'application' => $application,
            'saved' => $profile ? $this->is_saved((int) $profile['student_id'], (int) $id) : false,
        ], 'student_scholarships');
    }

    public function student_documents()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);

        if (!$profile) {
            $this->flash('error', 'Complete your student profile first.');
            $this->go('student/profile');
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? 'upload');

            try {
                if ($action === 'delete') {
                    $id = (int) ($_POST['student_document_id'] ?? 0);
                    $doc = $this->database()
                        ->table('student_documents')
                        ->where('id', $id)
                        ->where('student_id', (int) $profile['student_id'])
                        ->get(PDO::FETCH_ASSOC);
                    if ($doc) {
                        $this->database()->table('student_documents')->where('id', $id)->delete();
                        $this->flash('success', 'Document removed.');
                    }
                } else {
                    $this->save_student_document($_FILES['document_file'] ?? [], (int) $profile['student_id'], (int) ($_POST['document_type_id'] ?? 0), trim((string) ($_POST['notes'] ?? '')));
                    $this->flash('success', 'Document uploaded.');
                }
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }

            $this->go('student/documents');
        }

        $documents = $this->database()
            ->table('student_documents sd')
            ->select('sd.id AS student_document_id, sd.requirement_type_id AS document_type_id, sd.original_file_name AS original_name, sd.*, rt.requirement_name AS type_name')
            ->inner_join('requirement_types rt', 'rt.id = sd.requirement_type_id')
            ->where('sd.student_id', (int) $profile['student_id'])
            ->order_by('sd.uploaded_at', 'DESC')
            ->get_all(PDO::FETCH_ASSOC);

        $this->render('My Documents', 'student_documents', [
            'documents' => $documents,
            'document_types' => $this->documents(),
        ], 'student_documents');
    }

    public function student_apply($id)
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $scholarship = $this->scholarship((int) $id);

        if (!$profile || !$scholarship || $scholarship['status'] !== 'open') {
            show_404();
            return;
        }

        if (!$profile['profile_completed']) {
            $this->flash('error', 'Complete your profile before applying.');
            $this->go('student/profile');
        }

        $match = $this->match_result($profile, $scholarship);
        if (!$match['eligible']) {
            $this->flash('error', 'You are not eligible for this scholarship yet.');
            $this->go('student/scholarship/' . (int) $id);
        }

        if ($scholarship['application_type'] !== 'internal') {
            $this->flash('error', 'This scholarship uses an external application method. Follow the instructions on the details page.');
            $this->go('student/scholarship/' . (int) $id);
        }

        $documents = $this->scholarship_documents((int) $id);
        $existing_by_type = $this->student_documents_by_type((int) $profile['student_id']);

        if ($this->is_post()) {
            $this->verify_csrf();

            try {
                $application_id = $this->with_transaction(function () use ($profile, $id, $documents, $user) {
                    $application = $this->database()
                        ->table('applications')
                        ->select('id AS application_id, applications.*')
                        ->where('student_id', (int) $profile['student_id'])
                        ->where('scholarship_id', (int) $id)
                        ->get(PDO::FETCH_ASSOC);

                    if (!$application) {
                        $application_id = (int) $this->database()->table('applications')->insert([
                            'student_id' => (int) $profile['student_id'],
                            'scholarship_id' => (int) $id,
                            'application_code' => $this->application_code(),
                            'status' => 'submitted',
                            'submitted_at' => $this->now(),
                            'remarks' => trim((string) ($_POST['student_notes'] ?? '')),
                            'created_at' => $this->now(),
                        ]);
                        $this->add_application_history($application_id, null, 'submitted', (int) $user['user_id'], 'Application submitted by student.');
                    } else {
                        $application_id = (int) $application['application_id'];
                        $this->database()
                            ->table('applications')
                            ->where('id', $application_id)
                            ->update([
                                'status' => 'submitted',
                                'remarks' => trim((string) ($_POST['student_notes'] ?? '')),
                                'submitted_at' => $this->now(),
                                'updated_at' => $this->now(),
                            ]);
                        $this->add_application_history($application_id, $application['status'], 'submitted', (int) $user['user_id'], 'Application resubmitted by student.');
                    }

                    foreach ($documents as $document) {
                        if (!(int) $document['is_required']) {
                            continue;
                        }

                        $document_type_id = (int) $document['document_type_id'];
                        $student_document_id = (int) ($_POST['student_document_ids'][$document_type_id] ?? 0);

                        if ($student_document_id <= 0) {
                            $file = $this->nested_upload('documents', $document_type_id);
                            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                                $student_document_id = $this->save_student_document($file, (int) $profile['student_id'], $document_type_id, 'Uploaded during application.');
                            }
                        }

                        if ($student_document_id <= 0) {
                            throw new RuntimeException('Please upload or select ' . $document['document_name'] . '.');
                        }

                        $existing = $this->database()
                            ->table('application_documents')
                            ->where('application_id', $application_id)
                            ->where('requirement_type_id', $document_type_id)
                            ->get(PDO::FETCH_ASSOC);

                        if ($existing) {
                            $this->database()
                                ->table('application_documents')
                                ->where('id', (int) $existing['id'])
                                ->update([
                                    'student_document_id' => $student_document_id,
                                    'status' => 'pending',
                                    'updated_at' => $this->now(),
                                ]);
                        } else {
                            $this->database()->table('application_documents')->insert([
                                'application_id' => $application_id,
                                'student_document_id' => $student_document_id,
                                'requirement_type_id' => $document_type_id,
                                'status' => 'pending',
                                'created_at' => $this->now(),
                            ]);
                        }
                    }

                    return $application_id;
                });

                $provider_user = $this->provider_user_for_scholarship((int) $id);
                if ($provider_user) {
                    $this->notify((int) $provider_user['user_id'], 'New application received', $profile['first_name'] . ' ' . $profile['last_name'] . ' applied for ' . $scholarship['title'] . '.', 'application', 'provider/application/' . $application_id);
                }
                $this->notify(1, 'Application submitted', $profile['first_name'] . ' ' . $profile['last_name'] . ' submitted an application.', 'application', 'admin/application/' . $application_id);
                $this->log_action('submitted application', 'applications', $application_id, 'Student submitted ' . $scholarship['title'] . '.');
                $this->flash('success', 'Application submitted.');
                $this->go('student/application/' . $application_id);
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
                $this->go('student/apply/' . (int) $id);
            }
        }

        $this->render('Apply', 'student_apply', [
            'scholarship' => $scholarship,
            'documents' => $documents,
            'existing_by_type' => $existing_by_type,
            'match' => $match,
        ], 'student_scholarships');
    }

    public function student_applications()
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $applications = $profile ? $this->application_list(['a.student_id = ?'], [(int) $profile['student_id']], 'a.submitted_at DESC') : [];

        $this->render('My Applications', 'student_applications', [
            'applications' => $applications,
        ], 'student_applications');
    }

    public function student_application($id)
    {
        $user = $this->require_role('student');
        $profile = $this->student_profile_for_user((int) $user['user_id']);
        $application = $profile ? $this->application_detail((int) $id, ['a.student_id = ?'], [(int) $profile['student_id']]) : null;

        if (!$application) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            if (in_array($application['status'], ['submitted', 'under_review'], true)) {
                $this->database()
                    ->table('applications')
                    ->where('id', (int) $id)
                    ->update([
                        'status' => 'withdrawn',
                        'updated_at' => $this->now(),
                    ]);
                $this->add_application_history((int) $id, $application['status'], 'withdrawn', (int) $user['user_id'], 'Student withdrew the application.');
                $this->flash('success', 'Application withdrawn.');
            }
            $this->go('student/application/' . (int) $id);
        }

        $this->render('Application Details', 'student_application_detail', [
            'application' => $application,
            'documents' => $this->application_documents((int) $id),
            'history' => $this->application_history((int) $id),
        ], 'student_applications');
    }

    public function student_notifications()
    {
        $user = $this->require_role('student');
        $this->database()
            ->table('notifications')
            ->where('user_id', (int) $user['user_id'])
            ->update(['is_read' => 1]);

        $this->render('Notifications', 'notifications', [
            'notifications' => $this->notifications_for_user((int) $user['user_id'], 50),
            'portal' => 'student',
        ], 'student_notifications');
    }

    public function student_settings()
    {
        $user = $this->require_role('student');
        $this->settings_screen($user, 'student/settings', 'student_settings');
    }

    public function provider_pending()
    {
        $user = $this->require_role('provider', true);
        $provider = $this->provider_for_user((int) $user['user_id']);

        if ($provider && $provider['status'] === 'active' && $user['account_status'] === 'active') {
            $this->go('provider/dashboard');
        }

        $this->render('Provider Pending', 'provider_pending', [
            'provider' => $provider,
        ], 'provider_dashboard');
    }

    public function provider_dashboard()
    {
        [$user, $provider] = $this->require_provider();
        $provider_id = (int) $provider['provider_id'];
        $stats = [
            'total_scholarships' => (int) $this->database()
                ->table('scholarships')
                ->where('provider_id', $provider_id)
                ->where_null('deleted_at')
                ->count(),
            'open_scholarships' => (int) $this->database()
                ->table('scholarships')
                ->where('provider_id', $provider_id)
                ->where('status', 'open')
                ->count(),
            'pending_scholarships' => (int) $this->database()
                ->table('scholarships')
                ->where('provider_id', $provider_id)
                ->where('status', 'pending')
                ->count(),
            'applications_received' => (int) ($this->database()
                ->table('applications a')
                ->select_count('a.id', 'total')
                ->inner_join('scholarships s', 's.id = a.scholarship_id')
                ->where('s.provider_id', $provider_id)
                ->get(PDO::FETCH_ASSOC)['total'] ?? 0),
        ];
        $recent = $this->application_list(['s.provider_id = ?'], [(int) $provider['provider_id']], 'a.submitted_at DESC', 6);

        $this->render('Provider Dashboard', 'provider_dashboard', [
            'provider' => $provider,
            'stats' => $stats,
            'recent' => $recent,
            'notifications' => $this->notifications_for_user((int) $user['user_id'], 4),
        ], 'provider_dashboard');
    }

    public function provider_profile()
    {
        [$user, $provider] = $this->require_provider();

        if ($this->is_post()) {
            $this->verify_csrf();
            $this->with_transaction(function () use ($provider, $user) {
                $this->database()
                    ->table('providers')
                    ->where('id', (int) $provider['provider_id'])
                    ->update([
                        'provider_name' => trim((string) ($_POST['provider_name'] ?? '')),
                        'provider_type' => (string) ($_POST['provider_type'] ?? 'other'),
                        'contact_person' => trim((string) ($_POST['contact_person'] ?? '')),
                        'email' => trim((string) ($_POST['email'] ?? '')),
                        'phone_number' => trim((string) ($_POST['phone_number'] ?? '')),
                        'website_url' => trim((string) ($_POST['website_url'] ?? '')),
                        'address' => trim((string) ($_POST['address'] ?? '')),
                        'description' => trim((string) ($_POST['description'] ?? '')),
                        'updated_at' => $this->now(),
                    ]);

                $this->database()
                    ->table('users')
                    ->where('id', (int) $user['user_id'])
                    ->update([
                        'phone_number' => trim((string) ($_POST['phone_number'] ?? '')),
                        'updated_at' => $this->now(),
                    ]);
            });
            $this->log_action('updated provider profile', 'providers', (int) $provider['provider_id'], 'Provider updated organization profile.');
            $this->flash('success', 'Provider profile updated.');
            $this->go('provider/profile');
        }

        $this->render('Provider Profile', 'provider_profile', [
            'provider' => $provider,
        ], 'provider_profile');
    }

    public function provider_scholarships()
    {
        [$user, $provider] = $this->require_provider();

        if ($this->is_post()) {
            $this->verify_csrf();
            $id = (int) ($_POST['scholarship_id'] ?? 0);
            $action = (string) ($_POST['action'] ?? '');
            $scholarship = $this->database()
                ->table('scholarships')
                ->select('id AS scholarship_id, scholarships.*')
                ->where('id', $id)
                ->where('provider_id', (int) $provider['provider_id'])
                ->get(PDO::FETCH_ASSOC);

            if ($scholarship) {
                if ($action === 'close') {
                    $this->database()->table('scholarships')->where('id', $id)->update([
                        'status' => 'closed',
                        'updated_at' => $this->now(),
                    ]);
                    $this->flash('success', 'Scholarship closed.');
                } elseif ($action === 'archive') {
                    $this->database()->table('scholarships')->where('id', $id)->update([
                        'status' => 'archived',
                        'updated_at' => $this->now(),
                    ]);
                    $this->flash('success', 'Scholarship archived.');
                } elseif ($action === 'resubmit') {
                    $this->database()->table('scholarships')->where('id', $id)->update([
                        'status' => 'pending',
                        'rejection_reason' => null,
                        'updated_at' => $this->now(),
                    ]);
                    $this->notify(1, 'Scholarship approval needed', $scholarship['title'] . ' was resubmitted for review.', 'approval', 'admin/scholarships');
                    $this->flash('success', 'Scholarship resubmitted for approval.');
                }
            }
            $this->go('provider/scholarships');
        }

        $scholarships = $this->scholarship_list(['s.provider_id = ?', 's.deleted_at IS NULL'], [(int) $provider['provider_id']], 's.created_at DESC', 100);
        $this->render('My Scholarships', 'provider_scholarships', [
            'scholarships' => $scholarships,
            'provider' => $provider,
        ], 'provider_scholarships');
    }

    public function provider_scholarship_form($id = null)
    {
        [$user, $provider] = $this->require_provider();
        $id = $id ? (int) $id : 0;
        $scholarship = $id ? $this->scholarship($id) : null;

        if ($id && (!$scholarship || (int) $scholarship['provider_id'] !== (int) $provider['provider_id'])) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            try {
                $_POST['application_type'] = $scholarship['application_type'] ?? 'internal';
                $_POST['application_email'] = $scholarship['application_email'] ?? '';
                $saved_id = $this->save_scholarship($id, (int) $provider['provider_id'], (int) $user['user_id'], 'pending');
                $this->notify(1, 'Scholarship approval needed', trim((string) ($_POST['title'] ?? 'A scholarship')) . ' needs admin approval.', 'approval', 'admin/scholarship/' . $saved_id);
                $this->log_action($id ? 'updated scholarship' : 'created scholarship', 'scholarships', $saved_id, 'Provider submitted scholarship for approval.');
                $this->flash('success', 'Scholarship submitted for admin approval.');
                $this->go('provider/scholarships');
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
                $this->go($id ? 'provider/scholarship/edit/' . $id : 'provider/scholarship/new');
            }
        }

        $this->render($id ? 'Edit Scholarship' : 'Create Scholarship', 'scholarship_form', [
            'mode' => 'provider',
            'scholarship' => $scholarship,
            'providers' => [$provider],
            'categories' => $this->categories(),
            'courses' => $this->courses(),
            'education_levels' => $this->education_levels(),
            'documents' => $this->documents(),
            'selected_location' => $id ? $this->first_scholarship_location((int) $id) : ['region' => '', 'province' => '', 'city' => ''],
            'selected_categories' => $id ? array_column($this->scholarship_categories((int) $id), 'category_id') : [],
            'selected_courses' => $id ? array_column($this->scholarship_courses((int) $id), 'course_id') : [],
            'selected_levels' => $id ? array_column($this->scholarship_levels((int) $id), 'education_level_id') : [],
            'selected_documents' => $id ? array_column($this->scholarship_documents((int) $id), 'document_type_id') : [],
        ], $id ? 'provider_scholarships' : 'provider_create_scholarship');
    }

    public function provider_applications()
    {
        [, $provider] = $this->require_provider();
        $status = (string) ($_GET['status'] ?? '');
        $where = ['s.provider_id = ?'];
        $params = [(int) $provider['provider_id']];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }

        $this->render('Applicants', 'applications_table', [
            'heading' => 'Applicants',
            'subheading' => 'Review applications submitted to your scholarships.',
            'applications' => $this->application_list($where, $params, 'a.submitted_at DESC', 100),
            'status' => $status,
            'base_path' => 'provider/applications',
            'review_prefix' => 'provider/application/',
        ], 'provider_applications');
    }

    public function provider_application_review($id)
    {
        [$user, $provider] = $this->require_provider();
        $application = $this->application_detail((int) $id, ['s.provider_id = ?'], [(int) $provider['provider_id']]);
        if (!$application) {
            show_404();
            return;
        }

        $this->review_application($application, (int) $user['user_id'], 'provider/application/' . (int) $id, 'provider_applications');
    }

    public function provider_notifications()
    {
        $user = $this->require_role('provider');
        $this->database()
            ->table('notifications')
            ->where('user_id', (int) $user['user_id'])
            ->update(['is_read' => 1]);

        $this->render('Notifications', 'notifications', [
            'notifications' => $this->notifications_for_user((int) $user['user_id'], 50),
            'portal' => 'provider',
        ], 'provider_notifications');
    }

    public function provider_settings()
    {
        $user = $this->require_role('provider');
        $this->settings_screen($user, 'provider/settings', 'provider_settings');
    }

    public function admin_dashboard()
    {
        $this->require_role('admin');
        $stats = [
            'students' => (int) $this->database()->table('student_profiles')->count(),
            'providers' => (int) $this->database()->table('providers')->count(),
            'pending_providers' => (int) $this->database()->table('providers')->where('status', 'pending')->count(),
            'scholarships' => (int) $this->database()->table('scholarships')->where_null('deleted_at')->count(),
            'pending_scholarships' => (int) $this->database()->table('scholarships')->where('status', 'pending')->count(),
            'open_scholarships' => (int) $this->database()->table('scholarships')->where('status', 'open')->count(),
            'applications' => (int) $this->database()->table('applications')->count(),
        ];

        $this->render('Admin Dashboard', 'admin_dashboard', [
            'stats' => $stats,
            'recent_applications' => $this->application_list([], [], 'a.submitted_at DESC', 6),
            'activities' => $this->database()
                ->table('audit_logs al')
                ->select('al.id, al.user_id, al.action, al.table_name, al.record_id, al.description, al.ip_address, al.created_at, u.email')
                ->left_join('users u', 'u.id = al.user_id')
                ->order_by('al.created_at', 'DESC')
                ->limit(6)
                ->get_all(PDO::FETCH_ASSOC),
        ] + $this->admin_report_data(), 'admin_dashboard');
    }

    public function admin_users()
    {
        $this->require_role('admin');

        if ($this->is_post()) {
            $this->verify_csrf();
            $id = (int) ($_POST['user_id'] ?? 0);
            $status = (string) ($_POST['account_status'] ?? 'active');
            if (!in_array($status, ['active', 'inactive', 'pending', 'banned'], true)) {
                $this->flash('error', 'Invalid account status.');
            } elseif ($id === (int) $this->current_user['user_id'] && $status !== 'active') {
                $this->flash('error', 'You cannot lock your own admin account.');
            } elseif ($id !== (int) $this->current_user['user_id']) {
                $this->database()->table('users')->where('id', $id)->update([
                    'account_status' => $status,
                    'updated_at' => $this->now(),
                ]);
                $this->log_action('updated user status', 'users', $id, 'Admin changed account status to ' . $status . '.');
                $this->flash('success', 'User status updated.');
            }
            $this->go('admin/users');
        }

        $role = (string) ($_GET['role'] ?? '');
        $where = ['deleted_at IS NULL'];
        $params = [];
        if (in_array($role, ['admin', 'student', 'provider'], true)) {
            $where[] = 'r.role_name = ?';
            $params[] = $role;
        }

        $users_query = $this->database()
            ->table('users u')
            ->select('u.id AS user_id, r.role_name AS role, u.*')
            ->inner_join('roles r', 'r.id = u.role_id')
            ->where_null('u.deleted_at')
            ->order_by('u.created_at', 'DESC');
        if (in_array($role, ['admin', 'student', 'provider'], true)) {
            $users_query->where('r.role_name', $role);
        }
        $users = $users_query->get_all(PDO::FETCH_ASSOC);

        $this->render('Users', 'admin_users', [
            'users' => $users,
            'role' => $role,
        ], 'admin_users');
    }

    public function admin_user_detail($id)
    {
        $admin = $this->require_role('admin');
        $id = (int) $id;
        $user = $this->fetch_user('u.id = ?', [$id]);

        if (!$user) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $status = (string) ($_POST['account_status'] ?? '');

            if (!in_array($status, ['active', 'inactive', 'pending', 'banned'], true)) {
                $this->flash('error', 'Invalid account status.');
            } elseif ($id === (int) $admin['user_id'] && $status !== 'active') {
                $this->flash('error', 'You cannot lock your own admin account.');
            } else {
                $this->database()
                    ->table('users')
                    ->where('id', $id)
                    ->update([
                        'account_status' => $status,
                        'updated_at' => $this->now(),
                    ]);
                $this->log_action('updated user status', 'users', $id, 'Admin changed account status to ' . $status . '.');
                $this->flash('success', 'User status updated.');
            }

            $this->go('admin/user/' . $id);
        }

        $student = $user['role'] === 'student' ? $this->student_profile_for_user($id) : null;
        $provider = $user['role'] === 'provider' ? $this->provider_for_user($id) : null;
        $documents = $student ? $this->admin_student_documents($id) : [];
        $applications = $user['role'] === 'student'
            ? $this->application_list(['a.student_id = ?'], [$id], 'a.submitted_at DESC', 10)
            : [];
        $scholarships = $provider
            ? $this->scholarship_list(['s.provider_id = ?', 's.deleted_at IS NULL'], [(int) $provider['provider_id']], 's.created_at DESC', 10)
            : [];
        $provider_applications = $provider
            ? $this->application_list(['s.provider_id = ?'], [(int) $provider['provider_id']], 'a.submitted_at DESC', 10)
            : [];
        $activities = $user['role'] === 'admin'
            ? $this->database()
                ->table('audit_logs al')
                ->select('al.id, al.action, al.table_name, al.record_id, al.description, al.created_at')
                ->where('al.user_id', $id)
                ->order_by('al.created_at', 'DESC')
                ->limit(10)
                ->get_all(PDO::FETCH_ASSOC)
            : [];

        $this->render('User Detail', 'admin_user_detail', [
            'user_record' => $user,
            'student' => $student,
            'provider' => $provider,
            'documents' => $documents,
            'applications' => $applications,
            'scholarships' => $scholarships,
            'provider_applications' => $provider_applications,
            'activities' => $activities,
        ], 'admin_users');
    }

    public function admin_students()
    {
        $this->require_role('admin');
        $students = $this->fetch_all(
            'SELECT sp.id AS profile_id, sp.user_id AS student_id, sp.student_id_number AS student_number,
                sp.student_verification_status AS verification_status, sp.*, u.email, u.first_name, u.middle_name, u.last_name, u.account_status, c.course_code,
                (SELECT COUNT(*) FROM applications a WHERE a.student_id = sp.user_id) AS application_count
             FROM student_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             LEFT JOIN courses c ON c.id = sp.course_id
             ORDER BY u.last_name, u.first_name'
        );

        $this->render('Students', 'admin_students', [
            'students' => $students,
        ], 'admin_students');
    }

    public function admin_student_detail($id)
    {
        $admin = $this->require_role('admin');
        $id = (int) $id;
        $student = $this->student_profile_for_user($id);

        if (!$student) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();

            try {
                $this->update_student_document_verifications(
                    $id,
                    $_POST['document_verification_status'] ?? [],
                    $_POST['document_remarks'] ?? [],
                    (int) $admin['user_id']
                );
                $this->log_action('verified student documents', 'student_documents', $id, 'Admin updated reusable student document verification.');
                $this->flash('success', 'Student document verification saved.');
            } catch (Throwable $exception) {
                $this->flash('error', $exception->getMessage());
            }

            $this->go('admin/student/' . $id);
        }

        $this->render('Student Detail', 'admin_student_detail', [
            'student' => $student,
            'documents' => $this->admin_student_documents($id),
            'applications' => $this->application_list(['a.student_id = ?'], [$id], 'a.submitted_at DESC', 25),
        ], 'admin_students');
    }

    public function admin_providers()
    {
        $user = $this->require_role('admin');

        if ($this->is_post()) {
            $this->verify_csrf();
            $id = (int) ($_POST['provider_id'] ?? 0);
            $action = (string) ($_POST['action'] ?? '');
            $provider = $this->admin_provider_record($id);

            if ($provider) {
                $remarks = trim((string) ($_POST['admin_remarks'] ?? ''));
                $result = $this->admin_moderate_provider($user, $provider, $action, $remarks);
                $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
            } else {
                $this->flash('error', 'Provider not found.');
            }
            $this->go('admin/providers');
        }

        $this->render('Providers', 'admin_providers', [
            'providers' => $this->admin_provider_records(),
        ], 'admin_providers');
    }

    public function admin_provider_detail($id)
    {
        $user = $this->require_role('admin');
        $id = (int) $id;
        $provider = $this->admin_provider_record($id);

        if (!$provider) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? '');
            $remarks = trim((string) ($_POST['admin_remarks'] ?? ''));
            $result = $this->admin_moderate_provider($user, $provider, $action, $remarks);
            $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
            $this->go('admin/provider/' . $id);
        }

        $this->render('Provider Detail', 'admin_provider_detail', [
            'provider' => $provider,
            'summary' => $this->admin_provider_summary($id),
            'scholarships' => $this->scholarship_list(['s.provider_id = ?', 's.deleted_at IS NULL'], [$id], 's.created_at DESC', 10),
            'applications' => $this->application_list(['s.provider_id = ?'], [$id], 'a.submitted_at DESC', 10),
        ], 'admin_providers');
    }

    public function admin_scholarships()
    {
        $user = $this->require_role('admin');

        if ($this->is_post()) {
            $this->verify_csrf();
            $id = (int) ($_POST['scholarship_id'] ?? 0);
            $action = (string) ($_POST['action'] ?? '');
            $remarks = trim((string) ($_POST['admin_remarks'] ?? ''));
            $scholarship = $this->scholarship($id);

            if ($scholarship && empty($scholarship['deleted_at'])) {
                $result = $this->admin_moderate_scholarship($user, $scholarship, $action, $remarks);
                $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
            } else {
                $this->flash('error', 'Scholarship not found.');
            }
            $this->go('admin/scholarships');
        }

        $status = (string) ($_GET['status'] ?? '');
        $where = ['s.deleted_at IS NULL'];
        $params = [];
        if ($status !== '') {
            $where[] = 's.status = ?';
            $params[] = $status;
        }

        $this->render('Scholarships', 'admin_scholarships', [
            'scholarships' => $this->scholarship_list($where, $params, 's.status = "pending" DESC, s.created_at DESC', 200),
            'status' => $status,
        ], 'admin_scholarships');
    }

    public function admin_scholarship_review($id)
    {
        $user = $this->require_role('admin');
        $id = (int) $id;
        $scholarship = $this->scholarship($id);

        if (!$scholarship || !empty($scholarship['deleted_at'])) {
            show_404();
            return;
        }

        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? '');
            $remarks = trim((string) ($_POST['admin_remarks'] ?? ''));

            $result = $this->admin_moderate_scholarship($user, $scholarship, $action, $remarks);
            $this->flash($result['ok'] ? 'success' : 'error', $result['message']);

            $this->go('admin/scholarship/' . $id);
        }

        $this->render('Review Scholarship', 'admin_scholarship_review', [
            'scholarship' => $scholarship,
            'documents' => $this->scholarship_documents($id),
            'categories' => $this->scholarship_categories($id),
            'courses' => $this->scholarship_courses($id),
            'education_levels' => $this->scholarship_levels($id),
            'location_label' => $this->scholarship_location_label($id),
            'available_actions' => scholar_admin_review_actions($scholarship['status']),
        ], 'admin_scholarships');
    }

    public function admin_scholarship_form($id = null)
    {
        $this->admin_scholarship_editor_disabled($id);
    }

    public function admin_scholarship_editor_disabled($id = null)
    {
        $this->require_role('admin');
        $id = $id ? (int) $id : 0;

        if ($id > 0) {
            $scholarship = $this->scholarship($id);
            if ($scholarship && empty($scholarship['deleted_at'])) {
                $this->flash('error', 'Admins can review scholarships but cannot edit their content.');
                $this->go('admin/scholarship/' . $id);
            }
        }

        $this->flash('error', 'Admins can review scholarships but cannot create scholarship content.');
        $this->go('admin/scholarships');
    }

    public function admin_applications()
    {
        $this->require_role('admin');
        $status = (string) ($_GET['status'] ?? '');
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }

        $this->render('Applications', 'applications_table', [
            'heading' => 'Applications',
            'subheading' => 'Review submitted applications and compare student eligibility.',
            'applications' => $this->application_list($where, $params, 'a.submitted_at DESC', 150),
            'status' => $status,
            'base_path' => 'admin/applications',
            'review_prefix' => 'admin/application/',
        ], 'admin_applications');
    }

    public function admin_application_review($id)
    {
        $user = $this->require_role('admin');
        $application = $this->application_detail((int) $id);
        if (!$application) {
            show_404();
            return;
        }

        $this->review_application($application, (int) $user['user_id'], 'admin/application/' . (int) $id, 'admin_applications');
    }

    public function admin_categories()
    {
        $this->require_role('admin');
        $this->manage_simple_table(
            'scholarship_categories',
            'id',
            ['category_name', 'description'],
            'admin/categories',
            'admin_categories',
            'Categories',
            'Manage scholarship categories such as merit-based, need-based, government, and private.',
            'categories'
        );
    }

    public function admin_courses()
    {
        $this->require_role('admin');
        $this->manage_simple_table(
            'courses',
            'id',
            ['course_code', 'course_name'],
            'admin/courses',
            'admin_courses',
            'Courses',
            'Manage courses used by profiles and scholarship eligibility.',
            'courses'
        );
    }

    public function admin_documents()
    {
        $this->require_role('admin');
        $this->manage_simple_table(
            'requirement_types',
            'id',
            ['requirement_name', 'description'],
            'admin/documents',
            'admin_documents',
            'Requirement Types',
            'Manage reusable document requirements such as school ID, registration, grades, and income proof.',
            'documents'
        );
    }

    public function admin_education_levels()
    {
        $this->require_role('admin');
        $this->manage_simple_table(
            'education_levels',
            'id',
            ['level_name'],
            'admin/education-levels',
            'admin_education_levels',
            'Education Levels',
            'Manage supported education levels.',
            'education_levels'
        );
    }

    public function admin_announcements()
    {
        $user = $this->require_role('admin');

        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? 'save');
            $id = (int) ($_POST['announcement_id'] ?? 0);
            $target_role = (string) ($_POST['target_role'] ?? 'all');
            $target_role_id = $target_role === 'all' ? null : $this->role_id($target_role);

            if ($action === 'delete') {
                $this->database()->table('announcements')->where('id', $id)->delete();
                $this->flash('success', 'Announcement deleted.');
            } elseif ($id) {
                $existing = $this->database()->table('announcements')->where('id', $id)->get(PDO::FETCH_ASSOC);
                $status_value = (string) ($_POST['status'] ?? 'published');
                $update_fields = [
                    'title' => trim((string) ($_POST['title'] ?? '')),
                    'content' => trim((string) ($_POST['content'] ?? '')),
                    'target_role_id' => $target_role_id,
                    'status' => $status_value,
                    'updated_at' => $this->now(),
                ];
                if ($status_value === 'published' && empty($existing['published_at'])) {
                    $update_fields['published_at'] = $this->now();
                }
                $this->database()->table('announcements')->where('id', $id)->update($update_fields);
                $this->flash('success', 'Announcement updated.');
            } else {
                $status_value = (string) ($_POST['status'] ?? 'published');
                $this->database()->table('announcements')->insert([
                    'title' => trim((string) ($_POST['title'] ?? '')),
                    'content' => trim((string) ($_POST['content'] ?? '')),
                    'target_role_id' => $target_role_id,
                    'posted_by' => (int) $user['user_id'],
                    'status' => $status_value,
                    'published_at' => $status_value === 'published' ? $this->now() : null,
                    'created_at' => $this->now(),
                ]);
                $this->flash('success', 'Announcement posted.');
            }

            $this->go('admin/announcements');
        }

        $edit_id = (int) ($_GET['edit'] ?? 0);
        $this->render('Announcements', 'admin_announcements', [
            'announcements' => $this->fetch_all('SELECT a.id AS announcement_id, COALESCE(r.role_name, "all") AS target_role, a.*, u.email FROM announcements a LEFT JOIN roles r ON r.id = a.target_role_id LEFT JOIN users u ON u.id = a.posted_by ORDER BY a.created_at DESC'),
            'editing' => $edit_id ? $this->fetch('SELECT a.id AS announcement_id, COALESCE(r.role_name, "all") AS target_role, a.* FROM announcements a LEFT JOIN roles r ON r.id = a.target_role_id WHERE a.id = ?', [$edit_id]) : null,
        ], 'admin_announcements');
    }

    public function admin_reports()
    {
        $this->require_role('admin');
        $this->go('admin/dashboard#reports');
    }

    private function admin_report_data()
    {
        return [
            'application_statuses' => $this->fetch_all('SELECT status, COUNT(*) AS total FROM applications GROUP BY status ORDER BY total DESC'),
            'scholarship_statuses' => $this->fetch_all('SELECT status, COUNT(*) AS total FROM scholarships GROUP BY status ORDER BY total DESC'),
            'categories' => $this->fetch_all(
                'SELECT c.category_name, COUNT(scm.scholarship_id) AS total
                 FROM scholarship_categories c
                 LEFT JOIN scholarship_category_map scm ON scm.category_id = c.id
                 GROUP BY c.id
                 ORDER BY total DESC'
            ),
            'most_saved' => $this->fetch_all(
                'SELECT s.title, COUNT(ss.id) AS total
                 FROM scholarships s
                 LEFT JOIN saved_scholarships ss ON ss.scholarship_id = s.id
                 GROUP BY s.id
                 ORDER BY total DESC, s.title
                 LIMIT 8'
            ),
            'most_viewed' => $this->fetch_all(
                'SELECT s.title, COUNT(sv.id) AS total
                 FROM scholarships s
                 LEFT JOIN scholarship_views sv ON sv.scholarship_id = s.id
                 GROUP BY s.id
                 ORDER BY total DESC, s.title
                 LIMIT 8'
            ),
        ];
    }

    public function admin_audit_logs()
    {
        $this->require_role('admin');
        $q = trim((string) ($_GET['q'] ?? ''));
        $action = trim((string) ($_GET['action'] ?? ''));
        $table = trim((string) ($_GET['table'] ?? ''));
        $date_from = trim((string) ($_GET['date_from'] ?? ''));
        $date_to = trim((string) ($_GET['date_to'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per_page = 10;
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(al.action LIKE ? OR al.table_name LIKE ? OR al.description LIKE ? OR u.email LIKE ? OR CAST(al.record_id AS CHAR) LIKE ?)';
            $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
        }
        if ($action !== '') {
            $where[] = 'al.action = ?';
            $params[] = $action;
        }
        if ($table !== '') {
            $where[] = 'al.table_name = ?';
            $params[] = $table;
        }

        $valid_date_from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) === 1 ? $date_from : '';
        $valid_date_to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) === 1 ? $date_to : '';
        if ($valid_date_from !== '' && $valid_date_to !== '' && $valid_date_from > $valid_date_to) {
            [$valid_date_from, $valid_date_to] = [$valid_date_to, $valid_date_from];
        }
        if ($valid_date_from !== '') {
            $where[] = 'DATE(al.created_at) >= ?';
            $params[] = $valid_date_from;
        }
        if ($valid_date_to !== '') {
            $where[] = 'DATE(al.created_at) <= ?';
            $params[] = $valid_date_to;
        }

        $from_sql = ' FROM audit_logs al
                      LEFT JOIN users u ON u.id = al.user_id';
        $where_sql = '';
        if ($where) {
            $where_sql = ' WHERE ' . implode(' AND ', $where);
        }

        $count_row = $this->fetch('SELECT COUNT(*) AS total' . $from_sql . $where_sql, $params);
        $total_logs = (int) ($count_row['total'] ?? 0);
        $total_pages = max(1, (int) ceil($total_logs / $per_page));
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = ($page - 1) * $per_page;

        $sql = 'SELECT al.*, u.email' . $from_sql . $where_sql . ' ORDER BY al.created_at DESC LIMIT ' . $per_page . ' OFFSET ' . $offset;

        $active_filters = [];
        if ($q !== '') {
            $active_filters[] = 'Search: ' . $q;
        }
        if ($action !== '') {
            $active_filters[] = 'Action: ' . $action;
        }
        if ($table !== '') {
            $active_filters[] = 'Module: ' . $table;
        }
        if ($valid_date_from !== '') {
            $active_filters[] = 'From: ' . $valid_date_from;
        }
        if ($valid_date_to !== '') {
            $active_filters[] = 'To: ' . $valid_date_to;
        }

        $this->render('Audit Logs', 'admin_audit_logs', [
            'logs' => $this->fetch_all($sql, $params),
            'q' => $q,
            'action_filter' => $action,
            'table_filter' => $table,
            'date_from' => $valid_date_from,
            'date_to' => $valid_date_to,
            'action_options' => array_column($this->fetch_all('SELECT DISTINCT action FROM audit_logs WHERE action IS NOT NULL AND action <> "" ORDER BY action'), 'action'),
            'table_options' => array_column($this->fetch_all('SELECT DISTINCT table_name FROM audit_logs WHERE table_name IS NOT NULL AND table_name <> "" ORDER BY table_name'), 'table_name'),
            'active_filters' => $active_filters,
            'total_logs' => $total_logs,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => $total_pages,
            'showing_from' => $total_logs === 0 ? 0 : $offset + 1,
            'showing_to' => min($offset + $per_page, $total_logs),
        ], 'admin_audit_logs');
    }

    public function admin_settings()
    {
        $this->require_role('admin');
        if ($this->is_post()) {
            $this->verify_csrf();
            $this->flash('error', 'System settings are managed in the configuration file.');
            $this->go('admin/settings');
        }

        $this->render('Settings', 'admin_settings', [
            'app_url' => defined('APP_URL') ? APP_URL : '',
            'contact_email' => $this->mail_config('CONTACT_TO_ADDRESS') ?: $this->mail_config('MAIL_FROM_ADDRESS'),
            'mail_sender' => trim($this->mail_config('MAIL_FROM_NAME', 'Unified Scholarship Finder') . ' <' . $this->mail_config('MAIL_FROM_ADDRESS') . '>'),
        ], 'admin_settings');
    }

    private function render($title, $screen, $data = [], $active = '')
    {
        extract(array_merge($data, [
            'title' => $title,
            'screen' => $screen,
            'active' => $active,
            'current_user' => $this->current_user,
            'flashes' => $this->consume_flashes(),
            'csrf_field' => $this->csrf_field(),
        ]), EXTR_SKIP);
        include APP_DIR . 'views/layout.php';
    }

    private function review_application($application, $reviewer_id, $return_path, $active)
    {
        $application_id = (int) $application['application_id'];

        if ($this->is_post()) {
            $this->verify_csrf();
            $review_action = (string) ($_POST['review_action'] ?? 'application_decision');

            if ($review_action === 'document_review') {
                try {
                    $this->update_application_document_reviews(
                        $application_id,
                        $_POST['document_status'] ?? [],
                        $_POST['document_remarks'] ?? []
                    );
                    $this->log_action('reviewed application documents', 'application_documents', $application_id, 'Reviewer updated submitted document statuses.');
                    $this->flash('success', 'Document review saved.');
                } catch (Throwable $exception) {
                    $this->flash('error', $exception->getMessage());
                }

                $this->go($return_path);
            }

            $status = (string) ($_POST['status'] ?? 'under_review');
            if (!in_array($status, ['submitted', 'under_review', 'shortlisted', 'approved', 'rejected'], true)) {
                $status = 'under_review';
            }
            $remarks = trim((string) ($_POST['remarks'] ?? ''));

            $this->database()
                ->table('applications')
                ->where('id', $application_id)
                ->update([
                    'status' => $status,
                    'remarks' => $remarks,
                    'reviewed_by' => $reviewer_id,
                    'reviewed_at' => $this->now(),
                    'updated_at' => $this->now(),
                ]);
            $this->add_application_history($application_id, $application['status'], $status, $reviewer_id, $remarks);
            $this->notify((int) $application['student_user_id'], 'Application update', $application['title'] . ' is now ' . str_replace('_', ' ', $status) . '.', 'application', 'student/application/' . $application_id);
            $this->log_action('reviewed application', 'applications', $application_id, 'Reviewer changed status to ' . $status . '.');
            $this->flash('success', 'Application review saved.');
            $this->go($return_path);
        }

        $profile = [
            'education_level_id' => $application['education_level_id'],
            'course_id' => $application['course_id'],
            'gpa' => $application['gpa'],
            'family_income' => $application['family_income'],
            'gender' => $application['gender'],
            'birthdate' => $application['birthdate'],
            'is_pwd' => $application['is_pwd'],
            'is_indigenous' => $application['is_indigenous'],
            'is_solo_parent_child' => $application['is_solo_parent_child'],
            'region' => $application['region'],
            'province' => $application['province'],
            'city' => $application['city'],
        ];
        $scholarship = $this->scholarship((int) $application['scholarship_id']);
        $documents = $this->application_documents($application_id);

        $this->render('Review Application', 'application_review', [
            'application' => $application,
            'documents' => $documents,
            'document_summary' => $this->application_document_summary($documents),
            'history' => $this->application_history($application_id),
            'location_label' => $this->scholarship_location_label((int) $application['scholarship_id']),
            'match' => $this->match_result($profile, $scholarship),
        ], $active);
    }

    private function update_application_document_reviews($application_id, $statuses, $remarks)
    {
        if (!is_array($statuses)) {
            throw new RuntimeException('Document review data is invalid.');
        }

        $allowed_statuses = ['pending', 'accepted', 'rejected'];
        $documents = $this->application_documents((int) $application_id);
        $valid_ids = [];
        foreach ($documents as $document) {
            $valid_ids[(int) $document['application_document_id']] = true;
        }

        if (!$valid_ids) {
            throw new RuntimeException('No submitted documents were found for this application.');
        }

        $updates = [];
        foreach ($statuses as $document_id => $status) {
            $document_id = (int) $document_id;
            $status = (string) $status;

            if (!isset($valid_ids[$document_id])) {
                throw new RuntimeException('One of the selected documents does not belong to this application.');
            }

            if (!in_array($status, $allowed_statuses, true)) {
                throw new RuntimeException('Invalid document status selected.');
            }

            $remark = is_array($remarks) ? trim((string) ($remarks[$document_id] ?? '')) : '';
            $updates[] = [
                'document_id' => $document_id,
                'status' => $status,
                'remarks' => $remark !== '' ? $remark : null,
            ];
        }

        if (!$updates) {
            throw new RuntimeException('No document status changes were submitted.');
        }

        $this->with_transaction(function () use ($updates, $application_id) {
            foreach ($updates as $update) {
                $this->database()
                    ->table('application_documents')
                    ->where('id', (int) $update['document_id'])
                    ->where('application_id', (int) $application_id)
                    ->update([
                        'status' => $update['status'],
                        'remarks' => $update['remarks'],
                        'updated_at' => $this->now(),
                    ]);
            }
        });
    }

    private function application_document_summary($documents)
    {
        $summary = [
            'total' => count($documents),
            'pending' => 0,
            'accepted' => 0,
            'rejected' => 0,
        ];

        foreach ($documents as $document) {
            $status = (string) ($document['status'] ?? 'pending');
            if (array_key_exists($status, $summary)) {
                $summary[$status]++;
            }
        }

        return $summary;
    }

    private function admin_moderate_scholarship($user, $scholarship, $action, $remarks)
    {
        $current_status = (string) ($scholarship['status'] ?? '');
        $new_status = scholar_admin_action_status($action);

        if ($new_status === null) {
            return [
                'ok' => false,
                'message' => 'Invalid scholarship action.',
            ];
        }

        if ($current_status === $new_status) {
            return [
                'ok' => false,
                'message' => 'Scholarship is already ' . $new_status . '.',
            ];
        }

        $rejection_reason = $new_status === 'rejected' && $remarks !== '' ? $remarks : null;

        $update_fields = [
            'status' => $new_status,
            'rejection_reason' => $rejection_reason,
            'updated_at' => $this->now(),
        ];
        if ($new_status === 'open') {
            $update_fields['approved_by'] = (int) $user['user_id'];
            $update_fields['approved_at'] = $this->now();
        }
        $this->database()
            ->table('scholarships')
            ->where('id', (int) $scholarship['scholarship_id'])
            ->update($update_fields);

        $provider_user = $this->provider_user_for_scholarship((int) $scholarship['scholarship_id']);
        if ($provider_user) {
            $message = $scholarship['title'] . ' is now ' . $new_status . '.';
            if ($new_status === 'rejected' && $remarks !== '') {
                $message .= ' Remarks: ' . $remarks;
            }
            $this->notify((int) $provider_user['user_id'], 'Scholarship ' . $new_status, $message, 'approval', 'provider/scholarships');
        }

        $description = 'Admin changed scholarship status from ' . $current_status . ' to ' . $new_status . '.';
        if ($remarks !== '') {
            $description .= ' Remarks: ' . $remarks;
        }
        $this->log_action('reviewed scholarship', 'scholarships', (int) $scholarship['scholarship_id'], $description);

        return [
            'ok' => true,
            'message' => 'Scholarship status updated to ' . $new_status . '.',
        ];
    }

    private function start_registration_verification($type, array $data)
    {
        if (!in_array($type, ['student', 'provider'], true)) {
            throw new RuntimeException('Invalid registration type.');
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '') {
            throw new RuntimeException('Registration email is missing.');
        }

        $this->clear_registration_session();
        $_SESSION['registration_pending'] = [
            'type' => $type,
            'data' => $data,
        ];

        $this->send_registration_otp_for_pending($email, 'An OTP has been sent to your email address.');
    }

    private function pending_registration()
    {
        $pending = $_SESSION['registration_pending'] ?? null;
        if (!is_array($pending)) {
            return null;
        }

        $type = (string) ($pending['type'] ?? '');
        $data = $pending['data'] ?? null;
        if (!in_array($type, ['student', 'provider'], true) || !is_array($data)) {
            return null;
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '') {
            return null;
        }

        $pending['data']['email'] = $email;
        return $pending;
    }

    private function send_registration_otp_for_pending($email, $status_message)
    {
        $otp = (string) rand(100000, 999999);
        $this->send_registration_otp_email($email, $otp);
        $_SESSION['registration_otp'] = $otp;
        $_SESSION['registration_otp_time'] = time();
        $_SESSION['registration_status'] = $status_message;
    }

    private function complete_pending_registration(array $pending)
    {
        $type = (string) ($pending['type'] ?? '');
        $data = $pending['data'] ?? [];
        $email = trim((string) ($data['email'] ?? ''));

        if ($email === '' || $this->fetch_user('u.email = ?', [$email])) {
            throw new RuntimeException('That email is already registered.');
        }

        if ($type === 'provider') {
            return $this->create_verified_provider_registration($data);
        }

        return $this->create_verified_student_registration($data);
    }

    private function create_verified_student_registration(array $data)
    {
        $student_role_id = $this->role_id('student');
        $user_id = (int) $this->with_transaction(function () use ($data, $student_role_id) {
            $user_id = (int) $this->database()->table('users')->insert([
                'role_id' => $student_role_id,
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'],
                'last_name' => $data['last_name'],
                'phone_number' => $data['phone_number'],
                'account_status' => 'active',
                'created_at' => $this->now(),
            ]);

            $this->database()->table('student_profiles')->insert([
                'user_id' => $user_id,
                'student_id_number' => $data['student_id_number'],
                'school_name' => $data['school_name'],
                'education_level_id' => $data['education_level_id'],
                'course_id' => $data['course_id'],
                'year_level' => $data['year_level'],
                'gpa' => $data['gpa'],
                'family_income_bracket_id' => $data['family_income_bracket_id'],
                'profile_completed' => $data['profile_completed'],
                'created_at' => $this->now(),
            ]);

            return $user_id;
        });

        $this->log_action('registered student', 'users', $user_id, 'Student verified email and created an account.');

        return [
            'user_id' => $user_id,
            'message' => 'Email verified. Your account has been created.',
            'redirect' => 'student/profile',
        ];
    }

    private function create_verified_provider_registration(array $data)
    {
        $provider_role_id = $this->role_id('provider');
        $contact = trim((string) ($data['contact_person'] ?? ''));
        $parts = preg_split('/\s+/', $contact, 2);

        [$user_id, $provider_id] = $this->with_transaction(function () use ($data, $provider_role_id, $contact, $parts) {
            $user_id = (int) $this->database()->table('users')->insert([
                'role_id' => $provider_role_id,
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
                'first_name' => $parts[0] ?? 'Provider',
                'last_name' => $parts[1] ?? 'Account',
                'phone_number' => $data['phone_number'],
                'account_status' => 'pending',
                'created_at' => $this->now(),
            ]);

            $provider_id = (int) $this->database()->table('providers')->insert([
                'user_id' => $user_id,
                'provider_name' => $data['provider_name'],
                'provider_type' => $data['provider_type'],
                'contact_person' => $contact,
                'email' => $data['email'],
                'phone_number' => $data['phone_number'],
                'website_url' => $data['website_url'],
                'address' => $data['address'],
                'description' => $data['description'],
                'status' => 'pending',
                'created_at' => $this->now(),
            ]);

            return [$user_id, $provider_id];
        });

        $this->notify(1, 'Provider approval needed', 'A provider account is waiting for review.', 'approval', 'admin/providers');
        $this->log_action('registered provider', 'providers', $provider_id, 'Provider verified email and submitted registration.');

        return [
            'user_id' => $user_id,
            'message' => 'Email verified. Your registration has been submitted for approval.',
            'redirect' => 'provider/pending',
        ];
    }

    private function send_registration_otp_email($email, $otp)
    {
        $this->send_otp_email(
            $email,
            'Verify your Unified Scholarship Finder email',
            'Your OTP for email verification is: <b>' . scholar_h($otp) . '</b><br>This OTP will expire in 10 minutes.',
            "Your OTP for email verification is: {$otp}\nThis OTP will expire in 10 minutes."
        );
    }

    private function send_password_reset_otp_email($email, $otp)
    {
        $this->send_otp_email(
            $email,
            'Password Reset OTP',
            'Your OTP for password reset is: <b>' . scholar_h($otp) . '</b><br>This OTP will expire in 10 minutes.',
            "Your OTP for password reset is: {$otp}\nThis OTP will expire in 10 minutes."
        );
    }

    private function send_contact_email($name, $email, $message)
    {
        $to = $this->mail_config('CONTACT_TO_ADDRESS') ?: $this->mail_config('MAIL_FROM_ADDRESS');
        $submitted_at = date('M j, Y g:i A');
        $safe_name = scholar_h($name);
        $safe_email = scholar_h($email);
        $safe_message = nl2br(scholar_h($message));

        $html_body = <<<HTML
<p>A new contact message was submitted through Unified Scholarship Finder.</p>
<p><strong>Name:</strong> {$safe_name}<br>
<strong>Email:</strong> {$safe_email}<br>
<strong>Submitted:</strong> {$submitted_at}</p>
<p><strong>Message:</strong></p>
<p>{$safe_message}</p>
HTML;

        $text_body = "A new contact message was submitted through Unified Scholarship Finder.\n\n"
            . "Name: {$name}\n"
            . "Email: {$email}\n"
            . "Submitted: {$submitted_at}\n\n"
            . "Message:\n{$message}";

        $this->send_smtp_email(
            $to,
            'New message from Unified Scholarship Finder',
            $html_body,
            $text_body,
            $email,
            $name
        );
    }

    private function send_otp_email($email, $subject, $html_body, $text_body)
    {
        $this->send_smtp_email($email, $subject, $html_body, $text_body);
    }

    private function send_smtp_email($email, $subject, $html_body, $text_body, $reply_to_email = '', $reply_to_name = '')
    {
        if (!class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            throw new RuntimeException('PHPMailer is not installed.');
        }

        $host = $this->mail_config('MAIL_HOST');
        $port = (int) $this->mail_config('MAIL_PORT', 587);
        $username = $this->mail_config('MAIL_USERNAME');
        $password = $this->mail_config('MAIL_PASSWORD');
        $from = $this->mail_config('MAIL_FROM_ADDRESS') ?: $username;
        $from_name = $this->mail_config('MAIL_FROM_NAME', 'Unified Scholarship Finder');

        if ($host === '' || $port <= 0 || $username === '' || $password === '' || $from === '') {
            throw new RuntimeException('SMTP is not configured. Set MAIL_USERNAME and MAIL_PASSWORD in config.php.');
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Recipient email is invalid.');
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;

        $encryption = strtolower($this->mail_config('MAIL_ENCRYPTION', 'tls'));
        if ($encryption === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl' || $encryption === 'smtps') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        }

        $mail->setFrom($from, $from_name);
        $mail->addAddress($email);
        if ($reply_to_email !== '' && filter_var($reply_to_email, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($reply_to_email, $reply_to_name);
        }
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html_body;
        $mail->AltBody = $text_body;

        if (!$mail->send()) {
            throw new RuntimeException('SMTP send failed.');
        }
    }

    private function mail_failure_message(Throwable $exception)
    {
        return "We couldn't send the verification code right now. Please try again later.";
    }

    private function mail_config($name, $default = '')
    {
        return defined($name) ? trim((string) constant($name)) : (string) $default;
    }

    private function clear_reset_session()
    {
        unset(
            $_SESSION['reset_otp'],
            $_SESSION['reset_email'],
            $_SESSION['otp_time'],
            $_SESSION['otp_verified'],
            $_SESSION['status']
        );
    }

    private function clear_registration_session()
    {
        unset(
            $_SESSION['registration_pending'],
            $_SESSION['registration_otp'],
            $_SESSION['registration_otp_time'],
            $_SESSION['registration_status']
        );
    }

    private function admin_moderate_provider($user, $provider, $action, $remarks)
    {
        $action = (string) $action;
        $provider_id = (int) $provider['provider_id'];
        $provider_user_id = (int) ($provider['user_id'] ?? 0);
        $now = $this->now();

        if (!in_array($action, ['approve', 'reject', 'activate', 'deactivate'], true)) {
            return [
                'ok' => false,
                'message' => 'Invalid provider action.',
            ];
        }

        if ($action === 'approve') {
            $this->with_transaction(function () use ($user, $remarks, $provider_id, $provider_user_id, $now) {
                $this->database()->table('providers')->where('id', $provider_id)->update([
                    'status' => 'active',
                    'reviewed_by' => (int) $user['user_id'],
                    'reviewed_at' => $now,
                    'review_remarks' => $remarks,
                    'updated_at' => $now,
                ]);
                if ($provider_user_id > 0) {
                    $this->database()->table('users')->where('id', $provider_user_id)->update([
                        'account_status' => 'active',
                        'updated_at' => $now,
                    ]);
                }
            });
            $this->notify($provider_user_id, 'Provider approved', 'Your provider account is now active.', 'approval', 'provider/dashboard');
            $message = 'Provider approved.';
        } elseif ($action === 'reject') {
            $this->with_transaction(function () use ($user, $remarks, $provider_id, $provider_user_id, $now) {
                $this->database()->table('providers')->where('id', $provider_id)->update([
                    'status' => 'rejected',
                    'reviewed_by' => (int) $user['user_id'],
                    'reviewed_at' => $now,
                    'review_remarks' => $remarks,
                    'updated_at' => $now,
                ]);
                if ($provider_user_id > 0) {
                    $this->database()->table('users')->where('id', $provider_user_id)->update([
                        'account_status' => 'inactive',
                        'updated_at' => $now,
                    ]);
                }
            });
            $notification = 'Your provider registration was rejected.';
            if ($remarks !== '') {
                $notification .= ' Remarks: ' . $remarks;
            }
            $this->notify($provider_user_id, 'Provider rejected', $notification, 'approval', 'provider/pending');
            $message = 'Provider rejected.';
        } elseif ($action === 'deactivate') {
            $this->with_transaction(function () use ($provider_id, $provider_user_id, $now) {
                $this->database()->table('providers')->where('id', $provider_id)->update([
                    'status' => 'inactive',
                    'updated_at' => $now,
                ]);
                if ($provider_user_id > 0) {
                    $this->database()->table('users')->where('id', $provider_user_id)->update([
                        'account_status' => 'inactive',
                        'updated_at' => $now,
                    ]);
                }
            });
            $message = 'Provider deactivated.';
        } else {
            $this->with_transaction(function () use ($provider_id, $provider_user_id, $now) {
                $this->database()->table('providers')->where('id', $provider_id)->update([
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
                if ($provider_user_id > 0) {
                    $this->database()->table('users')->where('id', $provider_user_id)->update([
                        'account_status' => 'active',
                        'updated_at' => $now,
                    ]);
                }
            });
            $message = 'Provider activated.';
        }

        $description = 'Admin performed provider action: ' . $action . '.';
        if ($remarks !== '') {
            $description .= ' Remarks: ' . $remarks;
        }
        $this->log_action('reviewed provider', 'providers', $provider_id, $description);

        return [
            'ok' => true,
            'message' => $message,
        ];
    }

    private function settings_screen($user, $return_path, $active)
    {
        if ($this->is_post()) {
            $this->verify_csrf();
            $password = (string) ($_POST['password'] ?? '');
            $params = [
                trim((string) ($_POST['email'] ?? '')),
                trim((string) ($_POST['phone_number'] ?? '')),
                (int) $user['user_id'],
            ];

            if ($password !== '') {
                if (strlen($password) < 8 || $password !== (string) ($_POST['password_confirmation'] ?? '')) {
                    $this->flash('error', 'Passwords must match and be at least 8 characters.');
                    $this->go($return_path);
                }
                $params = [
                    trim((string) ($_POST['email'] ?? '')),
                    trim((string) ($_POST['phone_number'] ?? '')),
                    password_hash($password, PASSWORD_DEFAULT),
                    (int) $user['user_id'],
                ];
            }

            try {
                $fields = [
                    'email' => $params[0],
                    'phone_number' => $params[1],
                    'updated_at' => $this->now(),
                ];
                if (count($params) === 4) {
                    $fields['password_hash'] = $params[2];
                }
                $this->database()
                    ->table('users')
                    ->where('id', (int) $user['user_id'])
                    ->update($fields);
                $this->flash('success', 'Account settings updated.');
            } catch (Throwable $exception) {
                $this->flash('error', 'That email may already be used.');
            }
            $this->go($return_path);
        }

        $this->render('Settings', 'account_settings', [
            'user' => $user,
        ], $active);
    }

    private function manage_simple_table($table, $primary_key, $fields, $route, $active, $heading, $subheading, $list_key)
    {
        if ($this->is_post()) {
            $this->verify_csrf();
            $action = (string) ($_POST['action'] ?? 'save');
            $id = (int) ($_POST[$primary_key] ?? 0);

            try {
                $table = $this->assert_identifier($table);
                $primary_key = $this->assert_identifier($primary_key);
                if ($action === 'delete') {
                    $this->database()->table($table)->where($primary_key, $id)->delete();
                    $this->flash('success', 'Record deleted.');
                } elseif ($id) {
                    $update_fields = [];
                    foreach ($fields as $field) {
                        $update_fields[$this->assert_identifier($field)] = trim((string) ($_POST[$field] ?? ''));
                    }
                    $update_fields['updated_at'] = $this->now();
                    $this->database()->table($table)->where($primary_key, $id)->update($update_fields);
                    $this->flash('success', 'Record updated.');
                } else {
                    $insert_fields = [];
                    foreach ($fields as $field) {
                        $insert_fields[$this->assert_identifier($field)] = trim((string) ($_POST[$field] ?? ''));
                    }
                    $this->database()->table($table)->insert($insert_fields);
                    $this->flash('success', 'Record added.');
                }
            } catch (Throwable $exception) {
                $this->flash('error', 'Record could not be saved because it may already exist or is being used.');
            }

            $this->go($route);
        }

        $edit_id = (int) ($_GET['edit'] ?? 0);
        $table = $this->assert_identifier($table);
        $primary_key = $this->assert_identifier($primary_key);
        $order = $this->assert_identifier($fields[0]);
        $this->render($heading, 'simple_manage', [
            'heading' => $heading,
            'subheading' => $subheading,
            'route' => $route,
            'primary_key' => $primary_key,
            'fields' => $fields,
            'records' => $this->database()->table($table)->order_by($order, 'ASC')->get_all(PDO::FETCH_ASSOC),
            'editing' => $edit_id ? $this->database()->table($table)->where($primary_key, $edit_id)->get(PDO::FETCH_ASSOC) : null,
            'list_key' => $list_key,
        ], $active);
    }

    private function filtered_student_scholarships($profile)
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $category_id = (int) ($_GET['category_id'] ?? 0);
        $course_id = (int) ($_GET['course_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? 'open');

        $where = ['s.deleted_at IS NULL'];
        $params = [];
        if ($status !== '') {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(s.title LIKE ? OR p.provider_name LIKE ? OR s.description LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($category_id > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM scholarship_category_map x WHERE x.scholarship_id = s.id AND x.category_id = ?)';
            $params[] = $category_id;
        }
        if ($course_id > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM scholarship_courses x WHERE x.scholarship_id = s.id AND x.course_id = ?)';
            $params[] = $course_id;
        }

        $scholarships = $this->scholarship_list($where, $params, 's.status = "open" DESC, s.deadline ASC', 100);
        foreach ($scholarships as &$scholarship) {
            $scholarship['match'] = $this->match_result($profile, $scholarship);
            $scholarship['saved'] = $profile ? $this->is_saved((int) $profile['student_id'], (int) $scholarship['scholarship_id']) : false;
        }
        unset($scholarship);

        return [$scholarships, [
            'q' => $q,
            'category_id' => $category_id,
            'course_id' => $course_id,
            'status' => $status,
        ]];
    }

    private function save_scholarship($id, $provider_id, $created_by, $status)
    {
        $category_ids = array_map('intval', $_POST['category_ids'] ?? []);
        $course_ids = array_map('intval', $_POST['course_ids'] ?? []);
        $level_ids = array_map('intval', $_POST['education_level_ids'] ?? []);
        $document_ids = array_map('intval', $_POST['document_type_ids'] ?? []);

        if (!$provider_id || !$category_ids || !$level_ids || !$document_ids) {
            throw new RuntimeException('Select a provider, category, education level, and required document.');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = $this->unique_slug($this->slugify($title), $id);
        $amount = ($_POST['amount'] ?? '') === '' ? null : (float) $_POST['amount'];
        $application_type = (string) ($_POST['application_type'] ?? 'internal');
        if (!in_array($application_type, ['internal', 'external', 'walk_in', 'email'], true)) {
            $application_type = 'internal';
        }

        return $this->with_transaction(function () use ($id, $provider_id, $created_by, $title, $slug, $amount, $application_type, $status, $category_ids, $course_ids, $level_ids, $document_ids) {
            $scholarship_fields = [
                'provider_id' => $provider_id,
                'title' => $title,
                'slug' => $slug,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'benefits' => trim((string) ($_POST['benefits'] ?? '')),
                'slots_available' => ($_POST['slots_available'] ?? '') === '' ? null : (int) $_POST['slots_available'],
                'amount' => $amount,
                'coverage' => trim((string) ($_POST['coverage'] ?? '')),
                'application_type' => $application_type,
                'application_link' => trim((string) ($_POST['application_link'] ?? '')),
                'application_email' => trim((string) ($_POST['application_email'] ?? '')),
                'start_date' => ($_POST['start_date'] ?? '') ?: null,
                'deadline' => (string) ($_POST['deadline'] ?? date('Y-m-d')),
                'status' => $status,
            ];

            if ($id) {
                $this->database()
                    ->table('scholarships')
                    ->where('id', $id)
                    ->update($scholarship_fields + ['updated_at' => $this->now()]);
            } else {
                $id = (int) $this->database()->table('scholarships')->insert($scholarship_fields + [
                    'created_by' => $created_by,
                    'created_at' => $this->now(),
                ]);
            }

            $eligibility_fields = [
                'scholarship_id' => $id,
                'minimum_gpa' => ($_POST['minimum_gpa'] ?? '') === '' ? null : (float) $_POST['minimum_gpa'],
                'maximum_family_income' => ($_POST['maximum_family_income'] ?? '') === '' ? null : (float) $_POST['maximum_family_income'],
                'required_gender' => (string) ($_POST['required_gender'] ?? 'any'),
                'minimum_age' => ($_POST['minimum_age'] ?? '') === '' ? null : (int) $_POST['minimum_age'],
                'maximum_age' => ($_POST['maximum_age'] ?? '') === '' ? null : (int) $_POST['maximum_age'],
                'requires_pwd' => isset($_POST['requires_pwd']) ? 1 : 0,
                'requires_indigenous' => isset($_POST['requires_indigenous']) ? 1 : 0,
                'requires_solo_parent_child' => isset($_POST['requires_solo_parent_child']) ? 1 : 0,
                'other_eligibility_notes' => trim((string) ($_POST['other_eligibility_notes'] ?? '')),
            ];

            $existing_eligibility = $this->database()
                ->table('scholarship_eligibility')
                ->where('scholarship_id', $id)
                ->get(PDO::FETCH_ASSOC);

            if ($existing_eligibility) {
                $this->database()
                    ->table('scholarship_eligibility')
                    ->where('scholarship_id', $id)
                    ->update($eligibility_fields + ['updated_at' => $this->now()]);
            } else {
                $this->database()->table('scholarship_eligibility')->insert($eligibility_fields + ['created_at' => $this->now()]);
            }

            $this->replace_map('scholarship_category_map', 'scholarship_id', $id, 'category_id', $category_ids);
            $this->replace_map('scholarship_education_levels', 'scholarship_id', $id, 'education_level_id', $level_ids);
            $this->replace_map('scholarship_courses', 'scholarship_id', $id, 'course_id', $course_ids);
            $this->replace_map('scholarship_requirements', 'scholarship_id', $id, 'requirement_type_id', $document_ids, ['is_required' => 1]);

            $this->database()->table('scholarship_locations')->where('scholarship_id', $id)->delete();
            $region = $this->clean_location_value($_POST['region'] ?? '');
            $province = $this->clean_location_value($_POST['province'] ?? '');
            $city = $this->clean_location_value($_POST['city'] ?? '');
            if ($region !== '' || $province !== '' || $city !== '') {
                $this->database()->table('scholarship_locations')->insert([
                    'scholarship_id' => $id,
                    'region' => $region,
                    'province' => $province,
                    'city' => $city,
                    'created_at' => $this->now(),
                ]);
            }

            return $id;
        });
    }

    private function replace_map($table, $owner_key, $owner_id, $value_key, $values, $extra = [])
    {
        $table = $this->assert_identifier($table);
        $owner_key = $this->assert_identifier($owner_key);
        $value_key = $this->assert_identifier($value_key);
        $this->database()->table($table)->where($owner_key, $owner_id)->delete();
        foreach (array_unique(array_filter($values)) as $value) {
            $insert_fields = [
                $owner_key => $owner_id,
                $value_key => (int) $value,
            ];
            if ($extra) {
                foreach ($extra as $key => $extra_value) {
                    $insert_fields[$this->assert_identifier($key)] = $extra_value;
                }
            }
            $this->database()->table($table)->insert($insert_fields);
        }
    }

    private function scholarship_list($where = [], $params = [], $order = 's.deadline ASC', $limit = 50)
    {
         
        $sql = $this->scholarship_select();
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit;

        return $this->fetch_all($sql, $params);
    }

    private function scholarship($id)
    {
        return $this->fetch($this->scholarship_select() . ' WHERE s.id = ?', [$id]);
    }

    private function scholarship_select()
    {
        return 'SELECT s.id AS scholarship_id, s.rejection_reason AS admin_remarks, s.*, p.id AS provider_id, p.provider_name, p.provider_type, p.contact_person, p.email AS provider_email, p.website_url, p.address AS provider_address,
                    e.minimum_gpa, e.maximum_family_income, e.required_gender, e.minimum_age, e.maximum_age,
                    e.requires_pwd, e.requires_indigenous, e.requires_solo_parent_child, e.other_eligibility_notes,
                    (SELECT GROUP_CONCAT(c.category_name ORDER BY c.category_name SEPARATOR ", ") FROM scholarship_category_map scm INNER JOIN scholarship_categories c ON c.id = scm.category_id WHERE scm.scholarship_id = s.id) AS categories,
                    (SELECT GROUP_CONCAT(c.course_code ORDER BY c.course_code SEPARATOR ", ") FROM scholarship_courses sc INNER JOIN courses c ON c.id = sc.course_id WHERE sc.scholarship_id = s.id) AS courses,
                    (SELECT GROUP_CONCAT(el.level_name ORDER BY el.level_name SEPARATOR ", ") FROM scholarship_education_levels sel INNER JOIN education_levels el ON el.id = sel.education_level_id WHERE sel.scholarship_id = s.id) AS education_levels,
                    (SELECT COUNT(*) FROM applications a WHERE a.scholarship_id = s.id) AS application_count,
                    (SELECT COUNT(*) FROM applications a WHERE a.scholarship_id = s.id AND a.status = "approved") AS approved_count,
                    (SELECT COUNT(*) FROM saved_scholarships ss WHERE ss.scholarship_id = s.id) AS saved_count,
                    (SELECT COUNT(*) FROM scholarship_views sv WHERE sv.scholarship_id = s.id) AS view_count
                FROM scholarships s
                INNER JOIN providers p ON p.id = s.provider_id
                LEFT JOIN scholarship_eligibility e ON e.scholarship_id = s.id';
    }

    private function application_list($where = [], $params = [], $order = 'a.submitted_at DESC', $limit = 50)
    {
         
        $sql = $this->application_select();
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit;

        return $this->fetch_all($sql, $params);
    }

    private function application_detail($id, $where = [], $params = [])
    {
        array_unshift($where, 'a.id = ?');
        array_unshift($params, $id);
        $sql = $this->application_select() . ' WHERE ' . implode(' AND ', $where) . ' LIMIT 1';

        return $this->fetch($sql, $params);
    }

    private function application_select()
    {
        return 'SELECT a.id AS application_id, a.*, s.title, s.id AS scholarship_id, s.deadline, s.application_type, p.provider_name, p.id AS provider_id,
                    sp.id AS profile_id, sp.user_id AS student_id, sp.student_id_number AS student_number, sp.birthdate, sp.gender, sp.school_name, sp.school_email,
                    sp.education_level_id, sp.course_id, sp.year_level, sp.gpa, COALESCE(ib.max_income, ib.min_income, 0) AS family_income,
                    sp.is_pwd, sp.is_indigenous, sp.is_solo_parent_child, sp.student_verification_status AS verification_status, sp.address_line, sp.region, sp.province, sp.city, sp.postal_code,
                    u.id AS student_user_id, u.email AS student_email, u.first_name, u.middle_name, u.last_name, u.phone_number,
                    c.course_code, c.course_name,
                    (SELECT COUNT(*) FROM application_documents ad WHERE ad.application_id = a.id) AS document_count
                FROM applications a
                INNER JOIN scholarships s ON s.id = a.scholarship_id
                INNER JOIN providers p ON p.id = s.provider_id
                INNER JOIN users u ON u.id = a.student_id
                LEFT JOIN student_profiles sp ON sp.user_id = u.id
                LEFT JOIN courses c ON c.id = sp.course_id
                LEFT JOIN income_brackets ib ON ib.id = sp.family_income_bracket_id';
    }

     
    private function fetch($sql, $params = [])
    {
        $row = $this->database()->raw($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetch_all($sql, $params = [])
    {
        return $this->database()->raw($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function last_id()
    {
        return (int) $this->database()->last_id();
    }

    private function now()
    {
        return date('Y-m-d H:i:s');
    }

    private function with_transaction(callable $callback)
    {
        $db = $this->database();
        $db->transaction();

        try {
            $result = $callback();
            $db->commit();
            return $result;
        } catch (Throwable $exception) {
            $db->roll_back();
            throw $exception;
        }
    }

    private function assert_identifier($identifier)
    {
        $identifier = trim((string) $identifier);
        if (!preg_match('/^[a-zA-Z0-9_\.]+$/', $identifier)) {
            throw new InvalidArgumentException('Invalid SQL identifier.');
        }

        return $identifier;
    }

    private function current_user()
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return null;
        }

        return $this->fetch_user('u.id = ?', [(int) $id]);
    }

    private function fetch_user($where, $params = [])
    {
        $query = $this->database()
            ->table('users u')
            ->select('u.id AS user_id, r.role_name AS role, u.password_hash AS password, u.*')
            ->inner_join('roles r', 'r.id = u.role_id')
            ->where_null('u.deleted_at');

        if ($where === 'u.id = ?') {
            $query->where('u.id', (int) ($params[0] ?? 0));
        } elseif ($where === 'u.email = ?') {
            $query->where('u.email', (string) ($params[0] ?? ''));
        } else {
            return $this->fetch(
                'SELECT u.id AS user_id, r.role_name AS role, u.password_hash AS password, u.*
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 WHERE ' . $where . ' AND u.deleted_at IS NULL
                 LIMIT 1',
                $params
            );
        }

        $row = $query->get(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function role_id($role_name)
    {
        $role = $this->database()
            ->table('roles')
            ->select('id')
            ->where('role_name', $role_name)
            ->get(PDO::FETCH_ASSOC);
        if ($role) {
            return (int) $role['id'];
        }

        $fallbacks = ['admin' => 1, 'student' => 2, 'provider' => 3];
        return $fallbacks[$role_name] ?? null;
    }

    private function require_role($role, $allow_pending = false)
    {
        if (!$this->current_user) {
            $this->flash('error', 'Please log in first.');
            $this->go('login');
        }

        if ($this->current_user['role'] !== $role) {
            $this->flash('error', 'You do not have access to that page.');
            $this->go($this->dashboard_path($this->current_user));
        }

        if (!$allow_pending && $this->current_user['role'] === 'provider' && $this->current_user['account_status'] !== 'active') {
            $this->go('provider/pending');
        }

        if (!$allow_pending && in_array($this->current_user['account_status'], ['inactive', 'banned'], true)) {
            $this->flash('error', 'This account is not active.');
            $this->go('logout');
        }

        return $this->current_user;
    }

    private function require_provider()
    {
        $user = $this->require_role('provider');
        $provider = $this->provider_for_user((int) $user['user_id']);
        if (!$provider || $provider['status'] !== 'active') {
            $this->go('provider/pending');
        }

        return [$user, $provider];
    }

    private function dashboard_path($user)
    {
        if ($user['role'] === 'admin') {
            return 'admin/dashboard';
        }

        if ($user['role'] === 'provider') {
            return $user['account_status'] === 'active' ? 'provider/dashboard' : 'provider/pending';
        }

        return 'student/dashboard';
    }

    private function student_profile_for_user($user_id)
    {
        return $this->fetch(
            'SELECT sp.id AS profile_id, sp.user_id AS student_id, sp.student_id_number AS student_number,
                sp.student_verification_status AS verification_status, COALESCE(ib.max_income, ib.min_income, 0) AS family_income,
                sp.*, u.email, u.first_name, u.middle_name, u.last_name, u.phone_number, c.course_code, c.course_name, el.level_name, ib.bracket_name
             FROM student_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             LEFT JOIN courses c ON c.id = sp.course_id
             LEFT JOIN education_levels el ON el.id = sp.education_level_id
             LEFT JOIN income_brackets ib ON ib.id = sp.family_income_bracket_id
             WHERE sp.user_id = ?',
            [$user_id]
        );
    }

    private function provider_for_user($user_id)
    {
        $row = $this->database()
            ->table('providers')
            ->select('id AS provider_id, review_remarks AS admin_remarks, providers.*')
            ->where('user_id', $user_id)
            ->get(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function admin_provider_records()
    {
        $providers = $this->database()
            ->table('providers p')
            ->select('p.id AS provider_id, p.review_remarks AS admin_remarks, p.*, u.email AS account_email, u.account_status')
            ->left_join('users u', 'u.id = p.user_id')
            ->order_by('p.created_at', 'DESC')
            ->get_all(PDO::FETCH_ASSOC);

        usort($providers, static function ($left, $right) {
            $left_pending = ($left['status'] ?? '') === 'pending' ? 1 : 0;
            $right_pending = ($right['status'] ?? '') === 'pending' ? 1 : 0;
            if ($left_pending !== $right_pending) {
                return $right_pending <=> $left_pending;
            }
            return strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? ''));
        });

        return $providers;
    }

    private function admin_provider_record($provider_id)
    {
        $row = $this->database()
            ->table('providers p')
            ->select('p.id AS provider_id, p.review_remarks AS admin_remarks, p.*, u.id AS account_user_id, u.email AS account_email, u.first_name AS account_first_name, u.middle_name AS account_middle_name, u.last_name AS account_last_name, u.phone_number AS account_phone, u.account_status, u.created_at AS account_created_at, u.last_login_at, reviewer.email AS reviewed_by_email')
            ->left_join('users u', 'u.id = p.user_id')
            ->left_join('users reviewer', 'reviewer.id = p.reviewed_by')
            ->where('p.id', (int) $provider_id)
            ->get(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function admin_provider_summary($provider_id)
    {
        $provider_id = (int) $provider_id;
        $application_count = $this->database()
            ->table('applications a')
            ->select_count('a.id', 'application_count')
            ->inner_join('scholarships s', 's.id = a.scholarship_id')
            ->where('s.provider_id', $provider_id)
            ->get(PDO::FETCH_ASSOC);

        return [
            'scholarship_count' => (int) $this->database()
                ->table('scholarships')
                ->where('provider_id', $provider_id)
                ->where_null('deleted_at')
                ->count(),
            'open_scholarship_count' => (int) $this->database()
                ->table('scholarships')
                ->where('provider_id', $provider_id)
                ->where('status', 'open')
                ->where_null('deleted_at')
                ->count(),
            'application_count' => (int) ($application_count['application_count'] ?? 0),
        ];
    }

    private function provider_user_for_scholarship($scholarship_id)
    {
        $row = $this->database()
            ->table('scholarships s')
            ->select('u.id AS user_id, r.role_name AS role, u.password_hash AS password, u.*')
            ->inner_join('providers p', 'p.id = s.provider_id')
            ->inner_join('users u', 'u.id = p.user_id')
            ->inner_join('roles r', 'r.id = u.role_id')
            ->where('s.id', $scholarship_id)
            ->get(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function courses()
    {
        return $this->database()
            ->table('courses')
            ->select('id AS course_id, courses.*')
            ->order_by('course_code', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function categories()
    {
        return $this->database()
            ->table('scholarship_categories')
            ->select('id AS category_id, scholarship_categories.*')
            ->order_by('category_name', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function documents()
    {
        return $this->database()
            ->table('requirement_types')
            ->select('id AS document_type_id, requirement_name AS document_name, requirement_types.*')
            ->order_by('requirement_name', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function education_levels()
    {
        return $this->database()
            ->table('education_levels')
            ->select('id AS education_level_id, education_levels.*')
            ->order_by('id', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function income_brackets()
    {
        return $this->database()
            ->table('income_brackets')
            ->select('id AS income_bracket_id, income_brackets.*')
            ->order_by('min_income', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function scholarship_categories($scholarship_id)
    {
        return $this->database()
            ->table('scholarship_category_map scm')
            ->select('c.id AS category_id, c.*')
            ->inner_join('scholarship_categories c', 'c.id = scm.category_id')
            ->where('scm.scholarship_id', $scholarship_id)
            ->order_by('c.category_name', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function scholarship_courses($scholarship_id)
    {
        return $this->database()
            ->table('scholarship_courses sc')
            ->select('c.id AS course_id, c.*')
            ->inner_join('courses c', 'c.id = sc.course_id')
            ->where('sc.scholarship_id', $scholarship_id)
            ->order_by('c.course_code', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function scholarship_levels($scholarship_id)
    {
        return $this->database()
            ->table('scholarship_education_levels sel')
            ->select('el.id AS education_level_id, el.*')
            ->inner_join('education_levels el', 'el.id = sel.education_level_id')
            ->where('sel.scholarship_id', $scholarship_id)
            ->order_by('el.id', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function scholarship_documents($scholarship_id)
    {
        return $this->fetch_all(
            'SELECT rt.id AS document_type_id, rt.requirement_name AS document_name, rt.*, srd.is_required, srd.notes
             FROM scholarship_requirements srd
             INNER JOIN requirement_types rt ON rt.id = srd.requirement_type_id
             WHERE srd.scholarship_id = ?
             ORDER BY srd.is_required DESC, rt.requirement_name',
            [$scholarship_id]
        );
    }

    private function scholarship_locations($scholarship_id)
    {
        $rows = $this->database()
            ->table('scholarship_locations')
            ->where('scholarship_id', $scholarship_id)
            ->get_all(PDO::FETCH_ASSOC);

        $locations = [];
        $seen = [];
        foreach ($rows as $row) {
            $location = [
                'id' => (int) ($row['id'] ?? 0),
                'scholarship_id' => (int) ($row['scholarship_id'] ?? $scholarship_id),
                'region' => $this->clean_location_value($row['region'] ?? ''),
                'province' => $this->clean_location_value($row['province'] ?? ''),
                'city' => $this->clean_location_value($row['city'] ?? ''),
            ];
            if (!$this->has_location_restriction($location)) {
                continue;
            }
            $key = strtolower($location['region'] . '|' . $location['province'] . '|' . $location['city']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $locations[] = $location;
        }

        return $locations;
    }

    private function first_scholarship_location($scholarship_id)
    {
        $locations = $this->scholarship_locations($scholarship_id);
        return $locations[0] ?? ['region' => '', 'province' => '', 'city' => ''];
    }

    private function scholarship_location_label($scholarship_id)
    {
        $locations = $this->scholarship_locations($scholarship_id);
        if (!$locations) {
            return 'Open to all locations';
        }

        $labels = [];
        foreach ($locations as $location) {
            $parts = array_filter([$location['city'], $location['province'], $location['region']], static fn($part) => trim((string) $part) !== '');
            if ($parts) {
                $labels[] = implode(', ', $parts);
            }
        }

        return $labels ? implode('; ', $labels) : 'Open to all locations';
    }

    private function has_location_restriction($location)
    {
        return $this->clean_location_value($location['region'] ?? '') !== ''
            || $this->clean_location_value($location['province'] ?? '') !== ''
            || $this->clean_location_value($location['city'] ?? '') !== '';
    }

    private function clean_location_value($value)
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));
        if ($value === '') {
            return '';
        }

        $lower = strtolower($value);
        $placeholders = ['optional', 'n/a', 'na', 'none', 'not applicable', 'any', 'all', 'all areas', 'all locations', 'open to all', 'nationwide', 'region', 'province', 'city', 'province/city', 'province / city'];
        if (in_array($lower, $placeholders, true) || strlen($value) < 3) {
            return '';
        }

        return $value;
    }

    private function student_documents_by_type($student_id)
    {
        $rows = $this->database()
            ->table('student_documents sd')
            ->select('sd.id AS student_document_id, sd.requirement_type_id AS document_type_id, sd.original_file_name AS original_name, sd.*, rt.requirement_name AS type_name')
            ->inner_join('requirement_types rt', 'rt.id = sd.requirement_type_id')
            ->where('sd.student_id', $student_id)
            ->order_by('sd.uploaded_at', 'DESC')
            ->get_all(PDO::FETCH_ASSOC);

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[(int) $row['document_type_id']][] = $row;
        }

        return $mapped;
    }

    private function admin_student_documents($student_id)
    {
        return $this->database()
            ->table('student_documents sd')
            ->select('sd.id AS student_document_id, sd.requirement_type_id AS document_type_id, sd.original_file_name AS original_name, sd.*, rt.requirement_name AS type_name, verifier.email AS verified_by_email')
            ->inner_join('requirement_types rt', 'rt.id = sd.requirement_type_id')
            ->left_join('users verifier', 'verifier.id = sd.verified_by')
            ->where('sd.student_id', (int) $student_id)
            ->order_by('sd.uploaded_at', 'DESC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function update_student_document_verifications($student_id, $statuses, $remarks, $admin_id)
    {
        if (!is_array($statuses)) {
            throw new RuntimeException('Document verification data is invalid.');
        }

        $allowed_statuses = ['pending', 'verified', 'rejected'];
        $documents = $this->admin_student_documents((int) $student_id);
        $valid_ids = [];
        foreach ($documents as $document) {
            $valid_ids[(int) $document['student_document_id']] = true;
        }

        if (!$valid_ids) {
            throw new RuntimeException('This student has no uploaded documents to verify.');
        }

        $updates = [];
        foreach ($statuses as $document_id => $status) {
            $document_id = (int) $document_id;
            $status = (string) $status;

            if (!isset($valid_ids[$document_id])) {
                throw new RuntimeException('One of the selected documents does not belong to this student.');
            }

            if (!in_array($status, $allowed_statuses, true)) {
                throw new RuntimeException('Invalid document verification status selected.');
            }

            $remark = is_array($remarks) ? trim((string) ($remarks[$document_id] ?? '')) : '';
            $updates[] = [
                'document_id' => $document_id,
                'status' => $status,
                'remarks' => $remark !== '' ? $remark : null,
            ];
        }

        if (!$updates) {
            throw new RuntimeException('No document verification changes were submitted.');
        }

        $this->with_transaction(function () use ($updates, $student_id, $admin_id) {
            foreach ($updates as $update) {
                $reviewed = $update['status'] !== 'pending';
                $this->database()
                    ->table('student_documents')
                    ->where('id', (int) $update['document_id'])
                    ->where('student_id', (int) $student_id)
                    ->update([
                        'verification_status' => $update['status'],
                        'verified_by' => $reviewed ? (int) $admin_id : null,
                        'verified_at' => $reviewed ? $this->now() : null,
                        'remarks' => $update['remarks'],
                        'updated_at' => $this->now(),
                    ]);
            }
        });
    }

    private function application_documents($application_id)
    {
        return $this->database()
            ->table('application_documents ad')
            ->select('ad.id AS application_document_id, ad.requirement_type_id AS document_type_id, sd.original_file_name AS original_name, sd.file_path, sd.file_type, sd.file_size, rt.requirement_name AS document_name, ad.*')
            ->inner_join('student_documents sd', 'sd.id = ad.student_document_id')
            ->inner_join('requirement_types rt', 'rt.id = ad.requirement_type_id')
            ->where('ad.application_id', $application_id)
            ->order_by('rt.requirement_name', 'ASC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function application_history($application_id)
    {
        return $this->database()
            ->table('application_status_history ash')
            ->select('ash.*, u.email')
            ->left_join('users u', 'u.id = ash.changed_by')
            ->where('ash.application_id', $application_id)
            ->order_by('ash.created_at', 'DESC')
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function add_application_history($application_id, $old_status, $new_status, $user_id, $remarks)
    {
        $this->database()->table('application_status_history')->insert([
            'application_id' => $application_id,
            'old_status' => $old_status,
            'new_status' => $new_status,
            'changed_by' => $user_id,
            'remarks' => $remarks,
            'created_at' => $this->now(),
        ]);
    }

    private function is_saved($student_id, $scholarship_id)
    {
        return (bool) $this->database()
            ->table('saved_scholarships')
            ->select('id')
            ->where('student_id', $student_id)
            ->where('scholarship_id', $scholarship_id)
            ->get(PDO::FETCH_ASSOC);
    }

    private function match_result($profile, $scholarship)
    {
        if (!$profile) {
            return [
                'eligible' => false,
                'label' => 'Possibly Eligible',
                'percent' => 0,
                'passed' => [],
                'failed' => [],
                'missing' => ['Complete your student profile to calculate eligibility.'],
            ];
        }

        $checks = [];
        $missing = [];
        $course_ids = array_map('intval', array_column($this->scholarship_courses((int) $scholarship['scholarship_id']), 'course_id'));
        $level_ids = array_map('intval', array_column($this->scholarship_levels((int) $scholarship['scholarship_id']), 'education_level_id'));

        $checks['Education level matches.'] = !$level_ids || in_array((int) $profile['education_level_id'], $level_ids, true);
        $checks['Course/program is accepted.'] = !$course_ids || in_array((int) $profile['course_id'], $course_ids, true);

        if ($profile['gpa'] === null || $profile['gpa'] === '') {
            $missing[] = 'GPA/general average is missing.';
        } else {
            $checks['GPA meets the requirement.'] = $scholarship['minimum_gpa'] === null || (float) $profile['gpa'] <= (float) $scholarship['minimum_gpa'];
        }

        if ($profile['family_income'] === null || $profile['family_income'] === '') {
            $missing[] = 'Family income is missing.';
        } else {
            $checks['Family income is within the allowed range.'] = $scholarship['maximum_family_income'] === null || (float) $profile['family_income'] <= (float) $scholarship['maximum_family_income'];
        }

        $checks['Gender requirement is satisfied.'] = empty($scholarship['required_gender']) || $scholarship['required_gender'] === 'any' || $profile['gender'] === $scholarship['required_gender'];

        $age = $this->age_from_birthdate($profile['birthdate'] ?? null);
        if (($scholarship['minimum_age'] || $scholarship['maximum_age']) && $age === null) {
            $missing[] = 'Birthdate is missing for age checking.';
        } else {
            if ($scholarship['minimum_age']) {
                $checks['Age is above the minimum.'] = $age !== null && $age >= (int) $scholarship['minimum_age'];
            }
            if ($scholarship['maximum_age']) {
                $checks['Age is below the maximum.'] = $age !== null && $age <= (int) $scholarship['maximum_age'];
            }
        }

        $checks['PWD requirement is satisfied.'] = !(int) $scholarship['requires_pwd'] || (int) $profile['is_pwd'] === 1;
        $checks['Indigenous eligibility is satisfied.'] = !(int) $scholarship['requires_indigenous'] || (int) $profile['is_indigenous'] === 1;
        $checks['Solo parent household eligibility is satisfied.'] = !(int) $scholarship['requires_solo_parent_child'] || (int) $profile['is_solo_parent_child'] === 1;
        $checks['Scholarship is open and not expired.'] = $scholarship['status'] === 'open' && strtotime((string) $scholarship['deadline']) >= strtotime(date('Y-m-d'));

        $passed = [];
        $failed = [];
        foreach ($checks as $message => $ok) {
            if ($ok) {
                $passed[] = $message;
            } else {
                $failed[] = $message;
            }
        }

        $total = max(1, count($checks) + count($missing));
        $percent = (int) round((count($passed) / $total) * 100);
        $eligible = !$failed && !$missing;
        $label = $eligible ? 'Eligible' : ($percent >= 60 ? 'Possibly Eligible' : 'Not Eligible');

        return [
            'eligible' => $eligible,
            'label' => $label,
            'percent' => $percent,
            'passed' => $passed,
            'failed' => $failed,
            'missing' => $missing,
        ];
    }

    private function posted_profile_completed()
    {
        $required = ['student_number', 'school_name', 'education_level_id', 'course_id', 'year_level', 'gpa', 'family_income'];
        foreach ($required as $field) {
            if (!isset($_POST[$field]) || trim((string) $_POST[$field]) === '') {
                return 0;
            }
        }

        return 1;
    }

    private function profile_completion($profile)
    {
        if (!$profile) {
            return 0;
        }

        $fields = ['first_name', 'last_name', 'phone_number', 'student_number', 'birthdate', 'gender', 'city', 'province', 'school_name', 'education_level_id', 'course_id', 'year_level', 'gpa', 'family_income'];
        $filled = 0;
        foreach ($fields as $field) {
            if (isset($profile[$field]) && trim((string) $profile[$field]) !== '') {
                $filled++;
            }
        }

        return (int) round(($filled / count($fields)) * 100);
    }

    private function save_student_document($file, $student_id, $document_type_id, $notes = '')
    {
        if (!$document_type_id) {
            throw new RuntimeException('Choose a document type.');
        }

        $document_type = $this->database()
            ->table('requirement_types')
            ->select('id AS document_type_id, requirement_name AS document_name, requirement_types.*')
            ->where('id', $document_type_id)
            ->get(PDO::FETCH_ASSOC);
        if (!$document_type) {
            throw new RuntimeException('Document type was not found.');
        }

        $saved = $this->save_upload_file($file, 'student_' . $student_id . '_' . $document_type_id);
        return (int) $this->database()->table('student_documents')->insert([
            'student_id' => $student_id,
            'requirement_type_id' => $document_type_id,
            'document_name' => $document_type['document_name'],
            'original_file_name' => $saved['original_name'],
            'stored_file_name' => $saved['stored_file_name'],
            'file_path' => $saved['file_path'],
            'file_type' => $saved['file_type'],
            'file_size' => $saved['file_size'],
            'verification_status' => 'pending',
            'remarks' => $notes,
            'uploaded_at' => $this->now(),
        ]);
    }

    private function nested_upload($group, $key)
    {
        if (!isset($_FILES[$group]['name'][$key])) {
            return ['error' => UPLOAD_ERR_NO_FILE];
        }

        return [
            'name' => $_FILES[$group]['name'][$key],
            'type' => $_FILES[$group]['type'][$key],
            'tmp_name' => $_FILES[$group]['tmp_name'][$key],
            'error' => $_FILES[$group]['error'][$key],
            'size' => $_FILES[$group]['size'][$key],
        ];
    }

    private function save_upload_file($file, $prefix)
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Choose a file to upload.');
        }

        if ((int) $file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Each document must be 5MB or smaller.');
        }

        $original = (string) $file['name'];
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true)) {
            throw new RuntimeException('Documents must be PDF, JPG, JPEG, PNG, or TXT files.');
        }

        $dir = ROOT_DIR . 'public/uploads/documents';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target = $dir . DIRECTORY_SEPARATOR . $name;

        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('The uploaded file could not be moved.');
        }

        return [
            'file_path' => 'uploads/documents/' . $name,
            'original_name' => $original,
            'stored_file_name' => $name,
            'file_type' => strtoupper($extension),
            'file_size' => (int) $file['size'],
        ];
    }

    private function notify($user_id, $title, $message, $type = 'system', $link = null)
    {
        if (!$user_id) {
            return;
        }

        $this->database()->table('notifications')->insert([
            'user_id' => $user_id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
            'created_at' => $this->now(),
        ]);
    }

    private function notifications_for_user($user_id, $limit = 20)
    {
        return $this->database()
            ->table('notifications')
            ->where('user_id', $user_id)
            ->order_by('created_at', 'DESC')
            ->limit((int) $limit)
            ->get_all(PDO::FETCH_ASSOC);
    }

    private function announcements_for($role, $limit = 5)
    {
        return $this->fetch_all(
            'SELECT a.id AS announcement_id, COALESCE(r.role_name, "all") AS target_role, a.*
             FROM announcements a
             LEFT JOIN roles r ON r.id = a.target_role_id
             WHERE a.status = "published" AND (a.target_role_id IS NULL OR r.role_name = ?)
             ORDER BY a.published_at DESC, a.created_at DESC
             LIMIT ' . (int) $limit,
            [$role]
        );
    }

    private function record_view($scholarship_id)
    {
        $this->database()->table('scholarship_views')->insert([
            'scholarship_id' => $scholarship_id,
            'user_id' => $this->current_user['user_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'viewed_at' => $this->now(),
        ]);
    }

    private function log_action($action, $table, $record_id, $description)
    {
        $this->database()->table('audit_logs')->insert([
            'user_id' => $this->current_user['user_id'] ?? ($_SESSION['user_id'] ?? null),
            'action' => $action,
            'table_name' => $table,
            'record_id' => $record_id ?: null,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'created_at' => $this->now(),
        ]);
    }

    private function application_code()
    {
        return 'APP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    private function age_from_birthdate($birthdate)
    {
        if (!$birthdate) {
            return null;
        }

        try {
            return (new DateTime($birthdate))->diff(new DateTime('today'))->y;
        } catch (Throwable $exception) {
            return null;
        }
    }

    private function slugify($value)
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $value), '-'));
        return $slug ?: 'scholarship';
    }

    private function unique_slug($slug, $ignore_id = 0)
    {
        $base = $slug;
        $counter = 2;
        while ($this->database()
            ->table('scholarships')
            ->select('id')
            ->where('slug', $slug)
            ->where('id', '!=', $ignore_id)
            ->get(PDO::FETCH_ASSOC)) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function safe_redirect($fallback)
    {
        $path = trim((string) ($_POST['redirect_to'] ?? ''), '/');
        if ($path === '' || preg_match('/^https?:/i', $path)) {
            return $fallback;
        }

        return $path;
    }

    private function csrf_token()
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    private function csrf_field()
    {
        return '<input type="hidden" name="_csrf_token" value="' . scholar_h($this->csrf_token()) . '">';
    }

    private function verify_csrf()
    {
        $submitted = $_POST['_csrf_token'] ?? '';
        if (!is_string($submitted) || !hash_equals($this->csrf_token(), $submitted)) {
            http_response_code(419);
            exit('Invalid session token. Please refresh and try again.');
        }
    }

    private function flash($type, $message)
    {
        $_SESSION['_flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    private function consume_flashes()
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $flashes;
    }

    private function is_post()
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function go($path)
    {
        header('Location: ' . scholar_url($path));
        exit;
    }
}
