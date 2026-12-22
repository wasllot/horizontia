<?php

use Modules\Courses\Services\CourseService;
use Illuminate\Support\Facades\Storage;


/**
 * Upload base64 image into custom storage folder.
 *
 * @param string $dirName   Required. Directory name
 * @param string $imageUrl  Required. Base64 image string
 * @return array The process of array record
 */
if (! function_exists('uploadBase64Image')) {

    function uploadBase64Image($dirName, $name, $imageUrl)
    {

        $file_ext = ".png";
        $imageName = $name;
    
        // Get the storage disk dynamically
        $disk = getStorageDisk();
    
        // Check if the file already exists and generate a unique name if necessary
        $i = 0;
        while (Storage::disk($disk)->exists($dirName . '/' . $imageName . $file_ext)) {
            $i++;
            $imageName = preg_replace('/\(\d+\)$/', '', $name) . '(' . $i . ')';
        }
    
        $fileName = $imageName . $file_ext;
        $filePath = $dirName . '/' . $fileName;
    
        // Decode the base64 image
        $image = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $imageUrl));
        if ($image === false) {
            throw new \Exception("Failed to decode base64 image");
        }
    
        // Save the image file to the specified disk
        $storeFile = Storage::disk($disk)->put($filePath, $image);
        if ($storeFile === false) {
            throw new \Exception("Failed to save image file to disk: $filePath");
        }
    
        if ($storeFile) {
            return $filePath; // Return the full path to the saved file
        }
    
        return '';
    }
}


/**
*return pagination select options
*
* @return response()
*/
if (!function_exists('perPageOpt')) {

    function perPageOpt()
    {

        return [10, 20, 30, 50, 100, 200];
    }
}

/**
 * Get course duration in hours and minutes 
 * @param int $contentLength
 * @return string
 */
if (!function_exists('getCourseDuration')) {
    function getCourseDuration($contentLength)
    {
        if ($contentLength == 0) {
            return '';
        }

        $hours = floor($contentLength / 3600);
        $minutes = floor(($contentLength % 3600) / 60);
        $seconds = $contentLength % 60;

        $duration = '';

        if ($hours > 0) {
            $duration .= $hours . ' ' . ($hours > 1 ? __('courses::courses.hrs') : __('courses::courses.hr'));
        }

        if ($minutes > 0) {
            $duration .= ($duration ? ' : ' : '') . $minutes . ' ' . ($minutes > 1 ? __('courses::courses.mins') : __('courses::courses.min'));
        }

        if ($seconds > 0) {
            $duration .= ($duration ? ' : ' : '') . $seconds . ' ' . __('courses::courses.sec');
        }

        return $duration;
    }
}

/**
 * Get course duration in hours and minutes 
 * @param int $contentLength
 * @return string
 */
if (!function_exists('getCourseDurationWithoutSecond')) {
    function getCourseDurationWithoutSecond($contentLength)
    {
        if ($contentLength == 0) {
            return '';
        }

        $hours      = floor($contentLength / 3600);
        $minutes    = floor(($contentLength % 3600) / 60);
        $duration   = '';

        if ($hours > 0) {
            $duration .= $hours . ' ' . __('courses::courses.h');
        }

        if ($minutes > 0) {
            $duration .= $minutes . ' ' . __('courses::courses.m');
        }

        return $duration;
    }
}

if(!function_exists('courseMenuOptions')) {
    function courseMenuOptions($role)
    {
        switch ($role) {
            case 'tutor':
                return [
                    [
                        'tutorSortOrder' => 1,
                        'route' => 'courses.tutor.home',
                        'onActiveRoute' => ['courses.tutor.home'],
                        'title' => 'Inicio',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5M5 9v11h5v-6h4v6h5V9"/></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 8,
                        'route' => 'courses.tutor.gradebook',
                        'onActiveRoute' => ['courses.tutor.gradebook'],
                        'title' => 'Calificaciones',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4 6.8 19.1l1-5.8L3.5 9.2l5.9-.9z"/></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 8,
                        'route' => 'courses.tutor.question-bank',
                        'onActiveRoute' => ['courses.tutor.question-bank'],
                        'title' => 'Banco de preguntas',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 4,
                        'route' => 'courses.tutor.courses',
                        'onActiveRoute' => ['courses.tutor.courses', 'courses.tutor.edit-course', 'courses.tutor.create-course'],
                        'title' => 'Mis cursos',
                        'icon'  => '<i class="am-icon-book-1"></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 5,
                        'route' => 'courses.tutor.schedule-live-stream',
                        'onActiveRoute' => ['courses.tutor.schedule-live-stream'],
                        'title' => 'Programar en vivo',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#585858" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 6,
                        'route' => 'courses.tutor.manage-live-streams',
                        'onActiveRoute' => ['courses.tutor.manage-live-streams'],
                        'title' => 'Mis sesiones en vivo',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#585858" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"></path></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 7,
                        'route' => 'courses.tutor.content-studio',
                        'onActiveRoute' => ['courses.tutor.content-studio'],
                        'title' => 'Estudio de contenido',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#585858" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"></path></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ],
                    [
                        'tutorSortOrder' => 7,
                        'route' => 'courses.tutor.assignments',
                        'onActiveRoute' => ['courses.tutor.assignments'],
                        'title' => __('courses::courses.assignments') ?? 'Tareas y Trabajos',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#585858" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg></i>',
                        'accessibility' => ['tutor'],
                        'disableNavigate' => true,
                    ]
                ];
                break;
            case 'student':
                return [
                    [
                        'studentSortOrder' => 1,
                        'route' => 'courses.student.home',
                        'onActiveRoute' => ['courses.student.home'],
                        'title' => 'Inicio',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5M5 9v11h5v-6h4v6h5V9"/></svg></i>',
                        'accessibility' => ['student'],
                        'disableNavigate' => true,
                    ],
                    [
                        'studentSortOrder' => 4,
                        'route' => 'courses.student.calendar',
                        'onActiveRoute' => ['courses.student.calendar'],
                        'title' => 'Calendario',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></i>',
                        'accessibility' => ['student'],
                        'disableNavigate' => true,
                    ],
                    [
                        'studentSortOrder' => 4,
                        'route' => 'courses.student.grades',
                        'onActiveRoute' => ['courses.student.grades'],
                        'title' => 'Mis calificaciones',
                        'icon'  => '<i><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4 6.8 19.1l1-5.8L3.5 9.2l5.9-.9z"/></svg></i>',
                        'accessibility' => ['student'],
                        'disableNavigate' => true,
                    ],
                    [
                        'route' => 'courses.course-list',
                        'studentSortOrder' => 3,
                        'onActiveRoute' => ['courses.course-list'],
                        'title' => __('courses::courses.my_learning'),
                        'icon'  => '<i class="am-icon-book-1"></i>',
                        'accessibility' => ['student'],
                        'disableNavigate' => true,
                    ],
                    [
                        'route' => 'courses.search-courses',
                        'studentSortOrder' => 5,
                        'onActiveRoute' => ['courses.search-courses'],
                        'title' => __('courses::courses.find_courses'),
                        'icon'  => '<i class="am-icon-book"></i>',
                        'accessibility' => ['student'],
                        'disableNavigate' => true,
                    ],
                ];
                break;
            case 'admin':

            $routes =  [
                'courses.admin.courses' => __('courses::courses.all_courses'),
                'courses.admin.categories' => __('courses::courses.categories'),
                'courses.admin.course-enrollments' => __('courses::courses.course_enrollments'),
                'courses.admin.bundles' => 'Paquetes',
            ];

            if ((function_exists('isPaidSystem') && isPaidSystem()) || !function_exists('isPaidSystem')) {
                $routes['courses.admin.commission-setting'] =  __('courses::courses.commission_settings');
            }
            return [
                [
                    'title' =>  __('courses::courses.manage_courses'),
                    'icon'  => 'icon-book-open',
                    'routes' => $routes,
                ]
            ];
            break;
            default:
                return [];
        }
    }
}

if (!function_exists('courseEditUrl')) {
    /** URL of a wizard step; admins use their own route (the instructor one is role:tutor and would bounce them). */
    function courseEditUrl(string $tab, int|string $id): string
    {
        return route(\Modules\Courses\Services\CourseAccess::isAdmin() ? 'courses.admin.edit-course' : 'courses.tutor.edit-course', ['tab' => $tab, 'id' => $id]);
    }
}

if (!function_exists('courseListUrl')) {
    function courseListUrl(): string
    {
        return route(\Modules\Courses\Services\CourseAccess::isAdmin() ? 'courses.admin.courses' : 'courses.tutor.courses');
    }
}

if(!function_exists('getFeaturedCourses')) {
    function getFeaturedCourses($userId = null)
    {
        return (new CourseService())->getFeaturedCourses($userId);
    }
}
if (!function_exists('getVideoUrl')) {
    function getVideoUrl($curriculum) {
        if ($curriculum->type === 'yt_link') {
            // Extract YouTube video ID
            $videoId = '';
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $curriculum->media_path, $matches);
            if(isset($matches[1])) {
                $videoId = $matches[1];
            }
            return isset($videoId) ? 'https://www.youtube.com/embed/' . $videoId : '';
        } elseif ($curriculum->type === 'vm_link') {
            // Extract Vimeo video ID
            $videoId = '';
            preg_match('/vimeo\.com\/(\d+)/', $curriculum->media_path, $matches);
            if(isset($matches[1])) {
                $videoId = $matches[1];
            }
            return isset($videoId) ? 'https://player.vimeo.com/video/' . $videoId : '';
        } else {
            // MP4 file (private lesson file: short-lived URL, never a permanent public one)
            return lessonMediaUrl($curriculum->media_path);
        }
   }
}


if (!function_exists('scormEntryUrl')) {
    /**
     * Local installs keep serving SCORM from public/storage; remote private disks (R2/S3)
     * go through ScormAssetController, which checks enrollment on every file.
     * $version changes the address when the package is replaced, so browsers do not keep showing the old one.
     */
    function scormEntryUrl($curriculumId, ?string $mediaPath, ?int $version = null): string
    {
        if (empty($mediaPath)) {
            return '';
        }
        if (str_starts_with($mediaPath, 'storage/')) {
            return asset($mediaPath) . ($version ? '?v=' . $version : '');
        }
        $prefix = 'scorm/' . $curriculumId . '/';
        $entry = str_starts_with($mediaPath, $prefix) ? substr($mediaPath, strlen($prefix)) : $mediaPath;

        // In the path (not in the query) so the files the package asks for with relative addresses change too
        return route('courses.scorm.asset', ['curriculumId' => $curriculumId, 'path' => ($version ? 'r' . $version . '/' : '') . $entry]);
    }
}
