import 'flarum/common/models/Discussion';

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    canLikeFirstPost(): boolean | undefined;
    isFirstPostLiked(): boolean | undefined;
  }
}
