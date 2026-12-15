<?php

namespace Publish;

enum GitHubConclusion: string
{
    case success = "success";
    case failure = "failure";
    case cancelled = "cancelled";
    case skipped = "skipped";
    case startup_failure = "startup_failure";
    case timed_out = "timed_out";
    case neutral = "neutral";
    case action_required = "action_required";
    case stale = "stale";
}
