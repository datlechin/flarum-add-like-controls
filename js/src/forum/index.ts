import app from 'flarum/forum/app';

import addDiscussionControls from './addDiscussionControls';

export { default as extend } from './extend';

app.initializers.add('datlechin-add-like-controls', () => {
  addDiscussionControls();
});
