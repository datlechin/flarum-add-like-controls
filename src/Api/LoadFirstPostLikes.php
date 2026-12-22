<?php

/*
 * This file is part of datlechin/flarum-add-like-controls.
 *
 * Copyright (c) 2021 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\AddLikeControls\Api;

use Flarum\Api\Context;
use Flarum\Database\Eloquent\Collection;
use Flarum\Discussion\Discussion;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Loads what FirstPostLikeFields reads for a whole page of discussions at once.
 */
class LoadFirstPostLikes
{
    public function __invoke(Context $context, mixed $data): void
    {
        $actor = $context->getActor();

        if ($actor->isGuest()) {
            return;
        }

        /** @var Discussion[] $discussions */
        $discussions = is_array($data) ? $data['models'] : [$data];

        $discussions = (new Collection($discussions))->loadMissing([
            'firstPost' => fn (Relation $query) => $query->whereVisibleTo($actor),
            'firstPostLikes' => fn (Relation $query) => $query->where('post_likes.user_id', $actor->id),
        ]);

        foreach ($discussions as $discussion) {
            // The like policy reads the post's discussion.
            $discussion->firstPost?->setRelation('discussion', $discussion);
        }
    }
}
