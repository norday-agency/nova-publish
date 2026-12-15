<?php

namespace Tests;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Publish\PublishManager;
use Publish\Run;

class PublishManagerTest extends TestCase
{
    public function testLastRunThrowsException(): void
    {
        $this->expectExceptionMessage(
            "Workflow test-workflow.yml hasn't run yet. Run it once manually via GitHub to kickstart nova-publish."
        );

        // Seed the cache so the access token flow (JWT + installations) is skipped entirely.
        Cache::put("nova-publish-github-access-token", "fake-token");

        Http::fake([
            "api.github.com/repos/norday-agency/nova-publish/actions/workflows/test-workflow.yml/runs" => Http::response(
                ["workflow_runs" => []]
            ),
        ]);

        /** @var PublishManager $manager */
        $manager = app(PublishManager::class);
        $manager->getLastRun();
    }

    public function testGetLastRun(): void
    {
        Cache::put("nova-publish-github-access-token", "fake-token");

        Http::fake([
            "api.github.com/repos/norday-agency/nova-publish/actions/workflows/test-workflow.yml/runs" => Http::response(
                [
                    "workflow_runs" => [
                        [
                            "conclusion" => "success",
                            "status" => "completed",
                            "created_at" => "2025-01-01T00:00:00Z",
                            "updated_at" => "2025-01-01T00:01:00Z",
                        ],
                    ],
                ]
            ),
        ]);

        /** @var PublishManager $manager */
        $manager = app(PublishManager::class);

        $lastRun = $manager->getLastRun();

        $this->assertInstanceOf(Run::class, $lastRun);
    }

    /**
     * @dataProvider nonCompletedStatuses
     */
    public function testGetLastRunWithNonCompletedStatus(string $status): void
    {
        Cache::put("nova-publish-github-access-token", "fake-token");

        Http::fake([
            "api.github.com/repos/norday-agency/nova-publish/actions/workflows/test-workflow.yml/runs" => Http::response(
                [
                    "workflow_runs" => [
                        [
                            "conclusion" => null,
                            "status" => $status,
                            "created_at" => "2025-01-01T00:00:00Z",
                            "updated_at" => "2025-01-01T00:01:00Z",
                        ],
                    ],
                ]
            ),
        ]);

        /** @var PublishManager $manager */
        $manager = app(PublishManager::class);

        $lastRun = $manager->getLastRun();

        $this->assertSame($status, $lastRun->toArray()["status"]);
    }

    public static function nonCompletedStatuses(): array
    {
        return [
            "queued" => ["queued"],
            "in_progress" => ["in_progress"],
            "pending" => ["pending"],
            "requested" => ["requested"],
            "waiting" => ["waiting"],
        ];
    }

    /**
     * @dataProvider completedConclusions
     */
    public function testRunWithConclusion(string $conclusion): void
    {
        $run = Run::createFromGithubResponse([
            "conclusion" => $conclusion,
            "status" => "completed",
            "created_at" => "2025-01-01T00:00:00Z",
            "updated_at" => "2025-01-01T00:01:00Z",
        ]);

        $this->assertSame($conclusion, $run->toArray()["conclusion"]);
    }

    public static function completedConclusions(): array
    {
        return [
            "success" => ["success"],
            "failure" => ["failure"],
            "cancelled" => ["cancelled"],
            "skipped" => ["skipped"],
            "startup_failure" => ["startup_failure"],
            "timed_out" => ["timed_out"],
            "neutral" => ["neutral"],
            "action_required" => ["action_required"],
            "stale" => ["stale"],
        ];
    }

    public function testStartPublish(): void
    {
        Cache::put("nova-publish-github-access-token", "fake-token");

        Http::fake([
            "api.github.com/repos/norday-agency/nova-publish/actions/workflows/test-workflow.yml/runs" => Http::response(
                [
                    "workflow_runs" => [
                        [
                            "conclusion" => "success",
                            "status" => "completed",
                            "created_at" => "2025-01-01T00:00:00Z",
                            "updated_at" => "2025-01-01T00:01:00Z",
                        ],
                    ],
                ]
            ),
            "api.github.com/repos/norday-agency/nova-publish/actions/workflows/test-workflow.yml/dispatches" => Http::response(
                [],
                204
            ),
        ]);

        /** @var PublishManager $manager */
        $manager = app(PublishManager::class);

        $manager->publish("main");

        Http::assertSent(function ($request) {
            return str_contains($request->url(), "dispatches") &&
                $request["ref"] === "main";
        });
    }
}
