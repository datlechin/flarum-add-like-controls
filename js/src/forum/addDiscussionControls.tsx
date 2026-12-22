import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Button from 'flarum/common/components/Button';
import DiscussionPage from 'flarum/forum/components/DiscussionPage';
import DiscussionControls from 'flarum/forum/utils/DiscussionControls';
import type Component from 'flarum/common/Component';
import type Discussion from 'flarum/common/models/Discussion';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';

export default function addDiscussionControls() {
  extend(DiscussionControls, 'userControls', function (items: ItemList<Mithril.Children>, discussion: Discussion, context: Component) {
    const user = app.session.user;

    if (!user || context instanceof DiscussionPage || discussion.isHidden()) return;

    // A discussion last posted in before "Mark all as read" is always read, so Mark unread would do nothing.
    if ((user.markedAllAsReadAt()?.getTime() ?? 0) < (discussion.lastPostedAt()?.getTime() ?? 0)) {
      const isRead = discussion.isRead();

      items.add(
        'markAsRead',
        <Button
          icon={isRead ? 'fas fa-check-circle' : 'far fa-check-circle'}
          onclick={() => discussion.save(isRead ? { unread: true } : { lastReadPostNumber: discussion.lastPostNumber() })}
        >
          {app.translator.trans(
            isRead
              ? 'datlechin-add-like-controls.forum.discussion_controls.mark_unread_button'
              : 'datlechin-add-like-controls.forum.discussion_controls.mark_read_button'
          )}
        </Button>
      );
    }

    if (discussion.canLikeFirstPost()) {
      const isLiked = discussion.isFirstPostLiked();

      items.add(
        'like',
        <Button icon={isLiked ? 'fas fa-thumbs-up' : 'far fa-thumbs-up'} onclick={() => discussion.save({ isFirstPostLiked: !isLiked })}>
          {app.translator.trans(isLiked ? 'flarum-likes.forum.post.unlike_link' : 'flarum-likes.forum.post.like_link')}
        </Button>
      );
    }

    // Subscriptions adds its own Unignore button.
    if ('flarum-subscriptions' in flarum.extensions && discussion.subscription() !== 'ignore') {
      items.add(
        'ignore',
        <Button icon="far fa-eye-slash" onclick={() => discussion.save({ subscription: 'ignore' })}>
          {app.translator.trans('datlechin-add-like-controls.forum.discussion_controls.ignore_button')}
        </Button>
      );
    }
  });
}
