# Waterfront web — member and sponsor review

The web lifecycle and messaging tests use a disposable SQLite database, loopback HTTP, separate browser sessions and captured email. No real provider, charge, invitation or account is involved.

- Level 5 member: interest request, account registration, email verification, application photo and profile, review, scheduled payment visibility, manual grant or verified payment plus Level 1 activation.
- Level 5 sponsor: separate application and organization review; hosted experience draft, submission, return for changes, Level 1 approval/publication, guest list and check-in. Verify that the sponsor cannot see another host's guests.
- Level 1: create a Waterfront experience, draft ticket types/stages/capacity, publish free RSVP or manual admissions. Verify reservations, capacity, complimentary tickets and check-in. Live paid ticket sales are not part of this change.
- A member card shows only the display name, a separately shared avatar and the appropriate connection action. Other photos, private profile details and the Level 1 application photo are never exposed on that card.
- Both accounts must be active and opt in. Members can discover checked-in peers from the same completed event and active, approved sponsors that opt in. The sponsor shortcut lets people request the sponsor, not the sponsor browse unrelated member profiles. A third account cannot use a direct URL to read photos or messages. Only accepted connections can message. Removing or blocking a connection deletes its conversation for both people.
- In Memories, My event photos collects the signed-in member’s uploads across opened event albums. Other guests can see only approved images in albums they can access. Reply privately sends to the uploader’s existing accepted conversation. It does not publish text in the album; a removed, hidden or inaccessible photo is no longer linked from the conversation.
- VNV reuse: Waterfront uses the VNV Level 5 Messages Hub styles for the inbox, search, bubbles and mobile conversation layout. It keeps its own login, database and permissions. The VNV Events chat and its templates are unchanged.

## Verification

```sh
cd waterfront-platform
node tests/http.mjs --mounted --browser
node tests/website-interest.mjs
php tests/hosted-experiences.php
php tests/ticket-drafts.php
php tests/sponsors.php
```

The runner prints a temporary path for the mobile and desktop captures. Approval and checkout tests exercise test doubles, not live Stripe or SMTP.

## Deployment

Profile and messaging are off by default outside local testing. Before enabling, take a secure backup of the dedicated Waterfront database and migrate with `php bin/club.php migrate` from `waterfront-platform`. The migration creates `club_profile_details`, `club_profile_images` and `club_direct_messages` without copying VNV records. Confirm the table definitions and photo-reference column, then deploy and enable `WATERFRONT_MEMBER_SOCIAL_ENABLED=1`. Photo replies also depend on the existing moderated `WATERFRONT_COMMUNITY_ENABLED` feature and an opened event album. If necessary, turn the switch off; do not drop tables to roll back. These screens are for web; no native app build is part of this change.
