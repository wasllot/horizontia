<?php

namespace Modules\Courses\Livewire\Pages\Course;

use Modules\Courses\Models\Course;
use Modules\Courses\Services\CourseService;
use App\Facades\Cart;
use App\Models\Rating;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Modules\Courses\Models\CourseSession;
use Modules\Courses\Models\Enrollment;
use Livewire\Component;
use Livewire\WithPagination;

class CourseDetails extends Component
{
    use WithPagination;

    public $isLoading = true;

    public $slug;
    public $instructorCoursesCount;
    public $fullDescription = false;
    public $instructorReviewsCount;
    public $instructorAvgReviews;
    public $isBuyable = true;
    public $viewCourse = false;
    public $role = null;
    public $backRoute = null;
    /** The date a student picked for an in-person course (`?fecha=ID` in the URL). Always re-checked on the server before it is used. */
    #[Url(as: 'fecha')]
    public $sessionId = null;
    public $courseInCart = 0;
    public $cartItems = [];

    public $socialIcons = [
        'Facebook'      => 'am-icon-facebook-1',
        'X/Twitter'     => 'am-icon-twitter-02',
        'LinkedIn'      => 'am-icon-linkedin-02',
        'Instagram'     => 'am-icon-instagram',
        'Pinterest'     => 'am-icon-pinterest',
        'YouTube'       => 'am-icon-youtube',
        'TikTok'        => 'am-icon-tiktok-02',
        'WhatsApp'      => 'am-icon-whatsapp',
    ];

    public function mount()
    {
        $this->slug = request()->slug;
        $this->role = auth()?->user()?->role;

        if (!$this->course) {
            abort(404);
        }

        if (
            (!Auth::check() && $this->course->status != 'active') ||  (!auth()?->user()?->hasRole('admin') &&
                $this->course->instructor_id != Auth::id() &&
                $this->course->status != 'active')
        ) {
            abort(404);
        }
        $this->instructorCoursesCount   = (new CourseService())->getInstructorCoursesCount($this->course->instructor_id);
        $this->instructorReviewsCount   = Rating::where('ratingable_type', User::class)->where('ratingable_id', $this->course->instructor_id)->count();
        $this->instructorAvgReviews     = Rating::where('ratingable_type', User::class)->where('ratingable_id', $this->course->instructor_id)->avg('rating');
        if ($this->role == 'admin' || $this->course->instructor_id == Auth::id()) {
            $this->viewCourse = true;
        } elseif($this->role == 'student'){
            $courseAddedToStudent = (new CourseService())->getStudentCourse(
                courseId: $this->course->id, 
                studentId: Auth::id(),
                tutorId: $this->course->instructor_id
            );
            $this->viewCourse = !empty($courseAddedToStudent);
            $this->isBuyable = !$courseAddedToStudent;
        }

        if (!auth()?->user()?->hasRole('admin')) {
            $this->manageViews($this->course);
        }

        // In-person courses: keep only a valid, still-available date; with a single option, pick it for the student.
        if ($this->course->isOnsite()) {
            $this->sessionId = $this->selectedSession()?->id;
            if (!$this->sessionId) {
                $open = $this->dates->filter(fn ($d) => $d->isBookable());
                $this->sessionId = $open->count() === 1 ? $open->first()->id : null;
            }
        }
    }

    /** Upcoming dates of an in-person course, with how many seats are already taken. */
    #[Computed]
    public function dates()
    {
        if (!$this->course->isOnsite()) {
            return collect();
        }

        return $this->course->sessions()->upcoming()
            ->withCount(['enrollments as taken' => fn ($q) => $q->where('status', Enrollment::STATUSES['active'])])->get();
    }

    /** The chosen date, resolved from the database (the id in the URL/component is never trusted). */
    protected function selectedSession(): ?CourseSession
    {
        if (!$this->sessionId || !$this->course->isOnsite()) {
            return null;
        }
        $s = $this->dates->firstWhere('id', (int) $this->sessionId);

        return $s && $s->isBookable() ? $s : null;
    }

    public function selectSession($id): void
    {
        $s = $this->dates->firstWhere('id', (int) $id);
        if (!$s || !$s->isBookable()) {
            $this->dispatch('showAlertMessage', type: 'error', message: 'Esa fecha ya no está disponible. Elige otra.');

            return;
        }
        $this->sessionId = $s->id;
    }

    #[Computed(persist: true)]
    public function course()
    {
        return (new CourseService())->getCourse(
            slug: $this->slug,
            relations: [
                'category',
                'instructor',
                'instructor.languages',
                'instructor.profile',
                'instructor.socialProfiles',
                'instructor.address',
                'subCategory',
                'language',
                'thumbnail',
                'promotionalVideo',
                'pricing',
                'liveStreams' => function ($q) {
                    $q->where('status', \Modules\Courses\Models\CourseLiveStream::STATUS_SCHEDULED)
                      ->where('date_time', '>', \Modules\Courses\Models\CourseLiveStream::clock())
                      ->orderBy('date_time', 'asc');
                },
                'sections' => function($query) {
                    $query->withWhereHas('curriculums', function($subQuery) {
                        $subQuery->orderBy('sort_order', 'asc');
                        $subQuery->withContent();
                    });
                },
                'ratings.student.profile',
                'ratings.student.address'
            ],
            withAvg: [
                'ratings' => 'rating',
            ],
            withCount: [
                'ratings',
                'sections',
                'curriculums',
                'instructorReviews',
                'faqs',
                'enrollments',
                'instructor as active_students_count' => function ($query) {  // Count total enrollments
                    $query->withCount('courses')
                        ->join(config('courses.db_prefix') . 'courses', 'users.id', '=', config('courses.db_prefix') . 'courses.instructor_id')
                        ->join(config('courses.db_prefix') . 'enrollments', config('courses.db_prefix') . 'courses.id', '=', config('courses.db_prefix') . 'enrollments.course_id');
                },

            ],
            status: null
        );
    }

    #[Computed]
    public function totalArticles()
    {
        $count = 0;
        foreach ($this->course->sections as $section) {
            $count += count($section->curriculums->where('type', 'article'));
        }
        return $count;
    }

    #[Computed]
    public function totalVideos()
    {
        $count = 0;
        foreach ($this->course->sections as $section) {
            $count += count($section->curriculums->where('type', 'video'));
        }
        return $count;
    }

    /**
     * @return \Illuminate\View\View
     */
    public function render()
    {
        $course = $this->course;
        $totalArticles = $this->totalArticles;
        $totalVideos = $this->totalVideos;
        $cartItems = Cart::content();
        $this->courseInCart = $cartItems->where('cartable_type', Course::class)->where('cartable_id', $this->course->id)->count();
        $courseInCart = $this->courseInCart;
        $og_tags = [
            'og:title' => $this->course->title,
            'og:description' => $this->course->description,
            'og:image' => $this->course->thumbnail?->path ? mediaUrl($this->course->thumbnail?->path) : asset('modules/courses/images/logo.svg'),
            'og:url' =>  route('courses.course-detail', ['slug' => $this->course->slug]),
            'og:type' => 'website',
            'og:site_name' => setting('_general.site_name'),
            'og:locale' => 'en_US',
            'og:author' => $this->course->instructor->profile->full_name,
            'og:publisher' => $this->course->instructor->profile->full_name,
            'og:updated_time' => $this->course->updated_at,
            'og:creator' => $this->course->instructor->profile->full_name,
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $this->course->title,
            'twitter:description' => $this->course->description,
            'twitter:image' => $this->course->thumbnail?->path ? mediaUrl($this->course->thumbnail?->path) : asset('modules/courses/images/logo.svg'),
            'twitter:site' => '@' . setting('_general.site_name'),
            'twitter:creator' => '@' . $this->course->instructor->profile->full_name
        ];
        $selectedSession = $this->selectedSession();
        $eventSchema = $course->isOnsite() ? ['@context' => 'https://schema.org', '@graph' => app(\App\Services\Pages\EventsCatalog::class)->eventSchema($course, $this->dates)] : null;

        // "También en un paquete": the best-saving published bundle that contains this (online) course, unless the student already owns it.
        $courseBundle = null;
        if (!$course->isOnsite() && !$this->viewCourse) {
            $service = app(\Modules\Courses\Services\BundleService::class);
            $courseBundle = \Modules\Courses\Models\Bundle::active()->whereHas('courses', fn ($q) => $q->where($q->getModel()->getTable() . '.id', $course->id))
                ->with('courses.pricing')->get()->filter(fn ($b) => $service->isSellable($b))->sortByDesc(fn ($b) => $service->savingsPercent($b))->first();
            if ($courseBundle) {
                $courseBundle->percent = $service->savingsPercent($courseBundle);
            }
        }

        return view('courses::livewire.course.course-detail', compact('course', 'totalArticles', 'totalVideos', 'courseInCart', 'selectedSession', 'eventSchema', 'courseBundle'))->extends('layouts.frontend-app', ['pageTitle' => $course->title, 'pageDescription' => $course->description, 'metaImage' => $this->course->thumbnail?->path ? mediaUrl($this->course->thumbnail?->path) : asset('module/courses/images/logo.svg'), 'og_tags' => $og_tags]);
    }

    public function toggleDescription()
    {
        $this->fullDescription = !$this->fullDescription;
    }

    protected function manageViews($course)
    {
        $courseSessionKey = 'course_viewed_' . $course->id;

        if (!session()->has($courseSessionKey)) {
            $course->increment('views_count');
            session()->put($courseSessionKey, true);
        }
    }

    public function addStudentCourse()
    {
        $response = isDemoSite();
        if ($response) {
            $this->dispatch('showAlertMessage', type: 'error', title: __('general.demosite_res_title'), message: __('general.demosite_res_txt'));
            return;
        }
        if (!auth()?->check()) {
            $this->dispatch(
                'showAlertMessage',
                type: 'error',
                message: __('courses::courses.login_required')
            );
            return;
        }

        if (!auth()?->user()?->hasRole('student')) {
            $this->dispatch(
                'showAlertMessage',
                type: 'error',
                message: __('courses::courses.not_allowed')
            );
            return;
        }

        $isAdded = (new CourseService())->addStudentCourse(Auth::id(), $this->course->id);

        if (!$isAdded) {
            return;
        }

        $this->dispatch(
            'showAlertMessage',
            type: 'success',
            message: __('courses::courses.course_added_to_student_courses')
        );

        return redirect()->route('courses.course-taking', ['slug' => $this->course->slug]);
    }

    public function addToCart()
    {
        if ($this->putCourseInCart()) {
            $this->dispatch('cart-updated', cart_data: Cart::content(), discount: formatAmount(Cart::discount(), true), total: formatAmount(Cart::total(), true), subTotal: formatAmount(Cart::subtotal(), true), toggle_cart: 'open');
        }
    }

    /** One click: put the course in the cart and go straight to the one-page checkout. */
    public function buyNow()
    {
        if (!auth()->check()) {
            // Come back to this course after signing in; the visitor then presses "Comprar ahora" again.
            session(['url.intended' => route('courses.course-detail', ['slug' => $this->course->slug])]);

            return redirect()->route('login');
        }

        if ($this->putCourseInCart()) {
            return redirect()->route('checkout');
        }
    }

    /** Adds the course to the server-side cart (once). Returns false after telling the user why it could not. */
    protected function putCourseInCart(): bool
    {
        if (!auth()?->check()) {
            $this->dispatch('showAlertMessage', type: 'error', message: __('courses::courses.login_required'));
            return false;
        }

        if (!auth()?->user()?->hasRole('student')) {
            $this->dispatch('showAlertMessage', type: 'error', message: __('courses::courses.only_student_can_add_to_cart'));
            return false;
        }

        $session = null;
        if ($this->course->isOnsite()) {
            $session = $this->selectedSession();
            if (!$session) {
                $this->dispatch('showAlertMessage', type: 'error', message: $this->dates->isEmpty() ? 'Este curso aún no tiene fechas disponibles.' : 'Elige primero la fecha a la que quieres asistir.');

                return false;
            }
        }

        $data = [
            'id' => $this->course->id,
            'title' => $this->course->title,
            'price' => $this->course?->pricing?->final_price ?? 0,
            'category' => $this->course->category->name,
            'sub_category' => $this->course->subCategory->name,
            'slug' => $this->course->slug,
            'image' => $this->course->thumbnail?->path,
        ];
        if ($session) {
            // One date per course in the cart: choosing another date replaces the previous one.
            $data += ['session_id' => $session->id, 'session_label' => $session->whenLabel() . ' · ' . $session->city];
            Cart::remove($data['id'], Course::class);
        }
        Cart::add(
            cartableId: $data['id'],
            cartableType: Course::class,
            name: $data['title'],
            qty: 1,
            price: $this->course?->pricing?->final_price ?? 0,
            options: $data
        );

        return true;
    }


    public function enrollCourse()
    {
        if (isDemoSite()) {
            $this->dispatch('showAlertMessage', type: 'error', title: __('general.demosite_res_title'), message: __('general.demosite_res_txt'));
            return;
        }
        if (!auth()?->check()) {
            $this->dispatch(
                'showAlertMessage',
                type: 'error',
                message: __('courses::courses.login_required')
            );
            return;
        }

        if (!auth()?->user()?->hasRole('student')) {
            $this->dispatch(
                'showAlertMessage',
                type: 'error',
                message: __('courses::courses.not_allowed')
            );
            return;
        }
        $response = (new BookingService(Auth::user()))->enrollFreeCourse($this->course->id);

        if(empty($response['success'])) {
            return $this->dispatch(
                'showAlertMessage',
                type: 'error',
                message: __($response['message'])
            ); 
        }

        return redirect()->route('courses.course-list');
    }

    #[On('remove-course-cart')]
    public function removeCourseCart($params)
    {
        Cart::remove($params['cartable_id'], $params['cartable_type']);
        $this->courseInCart = Cart::content()->where('cartable_type', Course::class)->where('cartable_id', $this->course->id)->count();
        $this->reset(['courseInCart']);
    }
}
