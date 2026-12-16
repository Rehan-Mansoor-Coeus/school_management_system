<?php

namespace Tests\Unit\Timetable;

use App\Modules\Timetable\Services\TimetableAiService;
use Tests\TestCase;

class TimetableAiServiceTest extends TestCase
{
    public function test_extracts_json_from_fenced_openai_reply()
    {
        $service = $this->app->make(TimetableAiService::class);
        $parsed = $service->extractJson("Here you go:\n```json\n{\"reply\":\"Done\",\"slots\":[{\"course_id\":1,\"day_of_week\":1,\"start_time\":\"08:00\",\"end_time\":\"09:00\"}]}\n```");

        $this->assertSame('Done', $parsed['reply']);
        $this->assertCount(1, $parsed['slots']);
        $this->assertSame(1, $parsed['slots'][0]['course_id']);
    }

    public function test_extracts_plain_text_when_json_is_missing()
    {
        $service = $this->app->make(TimetableAiService::class);
        $parsed = $service->extractJson('No timetable could be built.');

        $this->assertSame('No timetable could be built.', $parsed['reply']);
        $this->assertSame([], $parsed['slots']);
    }
}
