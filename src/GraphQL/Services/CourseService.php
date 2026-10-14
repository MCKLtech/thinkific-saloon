<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Chapter;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\LessonLookup;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\ChapterById;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Course as CourseRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\CourseBySlug;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Courses;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\LessonById;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Reviews;

class CourseService extends Resource
{
    /**
     * Return the Courses
     *
     * @param int $per_page
     * @param array $filter
     * @return Paginator
     */
    public function courses(int $per_page = 50, array $filter = []): Paginator
    {
        $courses = new Courses($per_page, $filter);

        return $courses->paginate($this->connector);
    }

    /**
     * Get a Course by its slug
     *
     * @param string $slug
     * @return Course
     */
    public function bySlug(string $slug): Course
    {
        return $this->connector
            ->send(new CourseBySlug($slug))
            ->dtoOrFail();
    }

    /**
     * Return Courses filtered by their ids
     *
     * @param array $ids
     * @param int $per_page
     * @return Paginator
     */
    public function coursesByIds(array $ids, int $per_page = 50): Paginator
    {
        return $this->courses($per_page, ['ids' => array_values($ids)]);
    }

    /**
     * Return Courses belonging to a category
     *
     * @param string $category_id
     * @param int $per_page
     * @return Paginator
     */
    public function coursesByCategory(string $category_id, int $per_page = 50): Paginator
    {
        return $this->courses($per_page, ['categoryIds' => [$category_id]]);
    }

    /**
     * Get the Chapters and Lessons for a Course
     *
     * @param int $course_id
     * @param int $chapters_per_page
     * @param int $lessons_per_page
     * @param bool $include_draft_lessons
     * @return Paginator
     */
    public function chapters(
        int $course_id,
        int $chapters_per_page = 15,
        int $lessons_per_page = 50,
        bool $include_draft_lessons = false
    ): Paginator {
        $course = new CourseRequest($course_id, $chapters_per_page, $lessons_per_page, $include_draft_lessons);

        return $course->paginate($this->connector);
    }

    /**
     * Get the reviews for a Course
     *
     * @param string|int $course_id
     * @param int $per_page
     * @return Paginator
     */
    public function reviews(string|int $course_id, int $per_page = 50): Paginator
    {
        $reviews = new Reviews($course_id, $per_page);

        return $reviews->paginate($this->connector);
    }

    /**
     * Get a single Chapter by its id
     *
     * @param string $id
     * @return Chapter
     */
    public function chapter(string $id): Chapter
    {
        return $this->connector
            ->send(new ChapterById($id))
            ->dtoOrFail();
    }

    /**
     * Get a single Lesson by its id
     *
     * @param string $id
     * @return LessonLookup
     */
    public function lesson(string $id): LessonLookup
    {
        return $this->connector
            ->send(new LessonById($id))
            ->dtoOrFail();
    }

}
