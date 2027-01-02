<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | A list of notification type IDs and the messages associated with them.
    |
    */

    // CURRENCY_GRANT
    0   => [
        'name'    => 'Currency Grant',
        'message' => 'You have received a staff grant of {currency_quantity} {currency_name} from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Bank</a>)',
        'url'     => 'bank',
    ],

    // ITEM_GRANT
    1   => [
        'name'    => 'Item Grant',
        'message' => 'You have received a staff grant of {item_name} (×{item_quantity}) from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // CURRENCY_REMOVAL
    2   => [
        'name'    => 'Currency Removal',
        'message' => '{currency_quantity} {currency_name} was removed from your bank by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Bank</a>)',
        'url'     => 'bank',
    ],

    // ITEM_REMOVAL
    3   => [
        'name'    => 'Item Removal',
        'message' => '{item_name} (×{item_quantity}) was removed from your inventory by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // CURRENCY_TRANSFER
    4   => [
        'name'    => 'Currency Transfer',
        'message' => 'You have received {currency_quantity} {currency_name} from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Bank</a>)',
        'url'     => 'bank',
    ],

    // ITEM_TRANSFER
    5   => [
        'name'    => 'Item Transfer',
        'message' => 'You have received {item_name} (×{item_quantity}) from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // FORCED_ITEM_TRANSFER
    6   => [
        'name'    => 'Forced Item Transfer',
        'message' => '{item_name} (×{item_quantity}) was transferred out of your inventory by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // MUSTANG_UPLOAD
    7   => [
        'name'    => 'Mustang Upload',
        'message' => 'A new mustang (<a href="{mustang_url}">{mustang_slug}</a>) has been uploaded for you. (<a href="{url}">View Mustangs</a>)',
        'url'     => 'mustangs',
    ],

    // MUSTANG_CURRENCY_GRANT
    8   => [
        'name'    => 'Mustang Currency Grant',
        'message' => '{mustang_name} has received a staff grant of {currency_quantity} {currency_name} from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Bank</a>)',
        'url'     => 'mustang/{mustang_slug}/bank',
    ],

    // MUSTANG_CURRENCY_REMOVAL
    9   => [
        'name'    => 'Mustang Currency Removal',
        'message' => '{currency_quantity} {currency_name} was removed from {mustang_name} by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Bank</a>)',
        'url'     => 'mustang/{mustang_slug}/bank',
    ],

    // MUSTANG_PROFILE_EDIT
    10  => [
        'name'    => 'Mustang Profile Edited',
        'message' => '{mustang_name}\'s profile was edited by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Mustang</a>)',
        'url'     => 'mustang/{mustang_slug}/profile',
    ],

    // IMAGE_UPLOAD
    11  => [
        'name'    => 'Image Upload',
        'message' => 'A new image for {mustang_name} was uploaded by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Mustang</a>)',
        'url'     => 'mustang/{mustang_slug}/images',
    ],

    // MUSTANG_TRANSFER_RECEIVED
    12  => [
        'name'    => 'Mustang Transfer Received',
        'message' => 'You have received a transfer for <a href="{mustang_url}">{mustang_name}</a> from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/incoming',
    ],

    // MUSTANG_TRANSFER_REJECTED
    13  => [
        'name'    => 'Mustang Transfer Rejected',
        'message' => 'Your transfer request for <a href="{mustang_url}">{mustang_name}</a> was rejected by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/completed',
    ],

    // MUSTANG_TRANSFER_CANCELED
    14  => [
        'name'    => 'Mustang Transfer Cancelled',
        'message' => 'The transfer for <a href="{mustang_url}">{mustang_name}</a> was canceled by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/completed',
    ],

    // MUSTANG_TRANSFER_DENIED
    15  => [
        'name'    => 'Mustang Transfer Denied',
        'message' => 'Your transfer request for <a href="{mustang_url}">{mustang_name}</a> was denied by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/completed',
    ],

    // MUSTANG_TRANSFER_ACCEPTED
    16  => [
        'name'    => 'Mustang Transfer Accepted',
        'message' => 'Your transfer request for <a href="{mustang_url}">{mustang_name}</a> was accepted by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/completed',
    ],

    // MUSTANG_TRANSFER_APPROVED
    17  => [
        'name'    => 'Mustang Transfer Approved',
        'message' => 'The transfer for <a href="{mustang_url}">{mustang_name}</a> was approved by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/completed',
    ],

    // MUSTANG_SENT
    18  => [
        'name'    => 'Mustang Sent',
        'message' => '{mustang_name} was transferred to <a href="{recipient_url}">{recipient_name}</a> by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Mustang</a>)',
        'url'     => '/{mustang_url}',
    ],

    // MUSTANG_RECEIVED
    19  => [
        'name'    => 'Mustang Received',
        'message' => '{mustang_name} was transferred to you by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Mustang</a>)',
        'url'     => '/{mustang_url}',
    ],

    // SUBMISSION_APPROVED
    20  => [
        'name'    => 'Mission Entry Approved',
        'message' => 'Your mission entry (#{submission_id}) was approved by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Entry</a>)',
        'url'     => 'submissions/view/{submission_id}',
    ],

    // SUBMISSION_REJECTED
    21  => [
        'name'    => 'Mission Entry Rejected',
        'message' => 'Your mission entry (#{submission_id}) was rejected by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Entry</a>)',
        'url'     => 'submissions/view/{submission_id}',
    ],

    // CLAIM_APPROVED
    22  => [
        'name'    => 'Claim Approved',
        'message' => 'Your claim (#{submission_id}) was approved by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Claim</a>)',
        'url'     => 'claims/view/{submission_id}',
    ],

    // CLAIM_REJECTED
    23  => [
        'name'    => 'Claim Rejected',
        'message' => 'Your claim (#{submission_id}) was rejected by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Claim</a>)',
        'url'     => 'claims/view/{submission_id}',
    ],

    // GENO_GRANT
    24  => [
        'name'    => 'Geno Grant',
        'message' => 'A new Geno (<a href="{mustang_url}">{name}</a>) has been created for you. (<a href="{url}">View Genos</a>)',
        'url'     => 'genos',
    ],

    // DESIGN_APPROVED
    25  => [
        'name'    => 'Request Approved',
        'message' => 'The <a href="{design_url}">request</a> for <a href="{mustang_url}">{name}</a> has been approved. (<a href="{url}">View Design Approvals</a>)',
        'url'     => 'designs/approved',
    ],

    // DESIGN_REJECTED
    26  => [
        'name'    => 'Request Rejected',
        'message' => 'The <a href="{design_url}">request</a> for <a href="{mustang_url}">{name}</a> has been rejected. (<a href="{url}">View Design Approvals</a>)',
        'url'     => 'designs/rejected',
    ],

    // DESIGN_CANCELED
    27  => [
        'name'    => 'Request Sent Back',
        'message' => 'The <a href="{design_url}">request</a> for <a href="{mustang_url}">{name}</a> has been sent back to you to edit. (<a href="{url}">View Design Approvals</a>)',
        'url'     => 'designs',
    ],

    // TRADE_RECEIVED
    28  => [
        'name'    => 'Trade Received',
        'message' => 'You have received a new trade from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // TRADE_UPDATE
    29  => [
        'name'    => 'Trade Updated',
        'message' => '<a href="{sender_url}">{sender_name}</a> has updated their half of a trade. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // TRADE_CANCELED
    30  => [
        'name'    => 'Trade Cancelled',
        'message' => '<a href="{sender_url}">{sender_name}</a> has canceled a trade. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // TRADE_COMPLETED
    31  => [
        'name'    => 'Trade Completed',
        'message' => 'A trade has been completed. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // TRADE_REJECTED
    32  => [
        'name'    => 'Trade Rejected',
        'message' => 'A trade has been rejected from the mustang transfer queue. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // TRADE_CONFIRMED
    33  => [
        'name'    => 'Trade Confirmed',
        'message' => 'A trade has been confirmed and placed in the mustang transfer queue to be reviewed. (<a href="{url}">View Trade</a>)',
        'url'     => 'trades/{trade_id}',
    ],

    // BOOKMARK_TRADING
    34  => [
        'name'    => 'Bookmark Trading Status',
        'message' => 'A mustang you have bookmarked (<a href="{mustang_url}">{mustang_name}</a>) has had its Open For Trading status changed. (<a href="{url}">View Bookmarks</a>)',
        'url'     => 'account/bookmarks',
    ],

    // BOOKMARK_GIFTS
    35  => [
        'name'    => 'Bookmark Gift Art Status',
        'message' => 'A mustang you have bookmarked (<a href="{mustang_url}">{mustang_name}</a>) has had its Gift Art Allowed status changed. (<a href="{url}">View Bookmarks</a>)',
        'url'     => 'account/bookmarks',
    ],

    // BOOKMARK_OWNER
    36  => [
        'name'    => 'Bookmark Owner',
        'message' => 'A mustang you have bookmarked (<a href="{mustang_url}">{mustang_name}</a>) has been transferred to a different owner. (<a href="{url}">View Bookmarks</a>)',
        'url'     => 'account/bookmarks',
    ],

    // BOOKMARK_IMAGE
    37  => [
        'name'    => 'Bookmark Image',
        'message' => 'A new image has been uploaded for a mustang you have bookmarked (<a href="{mustang_url}">{mustang_name}</a>). (<a href="{url}">View Bookmarks</a>)',
        'url'     => 'account/bookmarks',
    ],

    // Technically this was acceptable before this point
    // MUSTANG_TRANSFER_ACCEPTABLE
    38  => [
        'name'    => 'Mustang Transfer Acceptable',
        'message' => 'The transfer for <a href="{mustang_url}">{mustang_name}</a> was approved by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Transfers</a>)',
        'url'     => 'mustangs/transfers/incoming',
    ],

    // BOOKMARK_GIFT_WRITING
    39  => [
        'message' => 'A mustang you have bookmarked (<a href="{mustang_url}">{mustang_name}</a>) has had its Gift Writing Allowed status changed. (<a href="{url}">View Bookmarks</a>)',
        'url'     => 'account/bookmarks',
    ],

    // USER_REACTIVATED
    103 => [
        'name'      => 'User Reactivated',
        'message'   => '<a href="{user_url}">{user_name}\'s</a> account has been reactivated by <a href="{staff_url}">{staff_name}</a>.',
        'url'       => '',
    ],

    // USER_DEACTIVATED
    104 => [
        'name'      => 'User Deactivated',
        'message'   => '<a href="{user_url}">{user_name}\'s</a> account has been deactivated by <a href="{staff_url}">{staff_name}</a>.',
        'url'       => '',
    ],

    // SUBMISSION_CANCELLED
    108 => [
        'name'    => 'Mission Entry Cancelled',
        'message' => 'Your mission entry (#{submission_id}) was cancelled and sent back to drafts by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Entry</a>)',
        'url'     => 'submissions/view/{submission_id}',
    ],

    // CLAIM_CANCELLED
    109 => [
        'name'    => 'Claim Cancelled',
        'message' => 'Your claim (#{submission_id}) was cancelled and sent back to drafts by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Claim</a>)',
        'url'     => 'claims/view/{submission_id}',
    ],

    // REPORT_ASSIGNED
    220 => [
        'name'    => 'Report Assigned',
        'message' => 'Your report (#{report_id}) was assigned to <a href="{staff_url}">{staff_name}</a>, you can expect a response soon. (<a href="{url}">View Report</a>)',
        'url'     => 'reports/view/{report_id}',
    ],

    // REPORT_CLOSED
    221 => [
        'name'    => 'Report Closed',
        'message' => 'Your report (#{report_id}) was closed by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Report</a>)',
        'url'     => 'reports/view/{report_id}',
    ],
    // Comment made on user's model
    // COMMENT_MADE
    239 => [
        'name'    => 'Comment Made',
        'message' => '<a href="{sender_url}">{sender}</a> has made a comment on {post_type}. <a href="{comment_url}">See Context.</a>',
        'url'     => '',
    ],
    // Comment recieved reply
    // COMMENT_REPLY
    240 => [
        'name'    => 'Comment Reply',
        'message' => '<a href="{sender_url}">{sender}</a> has made a reply to your comment. <a href="comment/{comment_url}">See Reply.</a>',
        'url'     => '',
    ],

    // MUSTANG_ITEM_GRANT
    501 => [
        'name'    => 'Mustang Item Grant',
        'message' => '{mustang_name} has received a staff grant of {item_name} (×{item_quantity}) from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'mustang/{mustang_slug}/inventory',
    ],

    // MUSTANG_ITEM_REMOVAL
    502 => [
        'name'    => 'Mustang Item Removal',
        'message' => '{item_name} (×{item_quantity}) was removed from {mustang_name} by <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Inventory</a>)',
        'url'     => 'mustang/{mustang_slug}/inventory',
    ],

    // GALLERY_SUBMISSION_COLLABORATOR
    505 => [
        'name'    => 'Gallery Submission Collaborator',
        'message' => '<a href="{sender_url}">{sender}</a> has added you as a collaborator on a gallery submission, which needs your approval. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_COLLABORATORS_APPROVED
    506 => [
        'name'    => 'Gallery Submission Collaborators Approved',
        'message' => 'All of the collaborators on your submission <strong>{submission_title}</strong> (#{submission_id}) have approved it, and it is now pending staff review. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_SUBMISSION_ACCEPTED
    507 => [
        'name'    => 'Gallery Submission Accepted',
        'message' => 'Your submission <strong>{submission_title}</strong> (#{submission_id}) was accepted. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/queue/{submission_id}',
    ],

    // GALLERY_SUBMISSION_REJECTED
    508 => [
        'name'    => 'Gallery Submission Rejected',
        'message' => 'Your submission <strong>{submission_title}</strong> (#{submission_id}) was rejected. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/queue/{submission_id}',
    ],

    // GALLERY_SUBMISSION_VALUED
    509 => [
        'name'    => 'Gallery Submission Valued',
        'message' => 'You have been awarded {currency_quantity} {currency_name} for the gallery submission <strong>{submission_title}</strong> (#{submission_id}). (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/queue/{submission_id}',
    ],

    // GALLERY_SUBMISSION_MOVED
    510 => [
        'name'    => 'Gallery Submission Moved',
        'message' => 'Your gallery submission <strong>{submission_title}</strong> (#{submission_id}) has been moved by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_SUBMISSION_MUSTANG
    511 => [
        'name'    => 'Gallery Submission Mustang',
        'message' => '<a href="{sender_url}">{sender}</a> has added your mustang <a href="{mustang_url}">{mustang}</a> to a gallery submission. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_SUBMISSION_FAVORITE
    512 => [
        'name'    => 'Gallery Submission Favorite',
        'message' => '<a href="{sender_url}">{sender}</a> has added your gallery submission <strong>{submission_title}</strong> (#{submission_id}) to their favorites. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_SUBMISSION_STAFF_COMMENTS
    513 => [
        'name'    => 'Gallery Submission Staff Comments',
        'message' => '<a href="{sender_url}">{sender}</a> updated the staff comments on your gallery submission <strong>{submission_title}</strong> (#{submission_id}). (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/queue/{submission_id}',
    ],

    // GALLERY_SUBMISSION_EDITED
    514 => [
        'name'    => 'Gallery Submission Edited',
        'message' => 'Your gallery submission <strong>{submission_title}</strong> (#{submission_id}) has been edited by <a href="{staff_url}">{staff_name}</a>. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_SUBMISSION_PARTICIPANT
    515 => [
        'name'    => 'Gallery Submission Participant',
        'message' => '<a href="{sender_url}">{sender}</a> has added you as a participant on a gallery submission. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // SIGHTING_RETURNED
    600 => [
        'name'    => 'Sighting Returned',
        'message' => 'Your claim on <strong>{sighting_name}</strong> was not finalized, so the mustang has returned to the wild. (<a href="{url}">View Sighting</a>)',
        'url'     => 'sightings/{sighting_id}',
    ],

    // SIGHTING_CLAIM_APPROVED
    601 => [
        'name'    => 'Sighting Claim Approved',
        'message' => 'Your claim on <strong>{sighting_name}</strong> was approved, and the mustang has been added to your Genos. (<a href="{url}">View Sighting</a>)',
        'url'     => 'sightings/{sighting_id}',
    ],

    // SIGHTING_CLAIM_REJECTED
    602 => [
        'name'    => 'Sighting Claim Rejected',
        'message' => 'Your claim art for <strong>{sighting_name}</strong> was not accepted{staff_comments}. You can link a different piece to claim it. (<a href="{url}">View Sighting</a>)',
        'url'     => 'sightings/{sighting_id}',
    ],

    // SIGHTING_DEADLINE
    603 => [
        'name'    => 'Sighting Claim Reminder',
        'message' => 'You have until <strong>{deadline}</strong> to link your art of <strong>{sighting_name}</strong>, or the mustang returns to the wild. (<a href="{url}">View Sighting</a>)',
        'url'     => 'sightings/{sighting_id}',
    ],

    // BIRTHDAY_REWARDED (Birthday Rewards extension)
    1105 => [
        'name'    => 'Happy Birthday to You',
        'message' => 'It\'s your birthday this month, {user_name}! A gift has been left in your inventory. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // RANK_REWARD (Rank Rewards extension)
    1107 => [
        'name'    => 'Rank Reward',
        'message' => 'You received rewards for being in the {rank_name} rank: {rewards}. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // RECIPE_GRANT (Crafting System extension)
    1108 => [
        'name'    => 'Recipe Grant',
        'message' => 'You have unlocked the recipe <a href="{recipe_url}">{recipe_name}</a>, from <a href="{sender_url}">{sender_name}</a>. (<a href="{url}">View Crafting</a>)',
        'url'     => 'crafting',
    ],

    // GALLERY_XP_AWARDED
    1109 => [
        'name'    => 'Gallery XP Given',
        'message' => 'Your gallery submission <strong>{submission_title}</strong> earned <strong>{xp} XP</strong> for its mustangs and handlers. (<a href="{url}">View Submission</a>)',
        'url'     => 'gallery/view/{submission_id}',
    ],

    // GALLERY_XP_DENIED
    1110 => [
        'name'    => 'Gallery XP Denied',
        'message' => 'The XP for your gallery submission <strong>{submission_title}</strong> was not approved. The piece stays in the gallery, and any items you attached have been returned. (<a href="{url}">View Details</a>)',
        'url'     => 'gallery/queue/{submission_id}',
    ],

    // LEVEL_REWARD
    1111 => [
        'name'    => 'Level Reward',
        'message' => '{character_name} reached <strong>{level_name}</strong>! You received: {rewards}. (<a href="{url}">View Inventory</a>)',
        'url'     => 'inventory',
    ],

    // FACILITY_ART_APPROVED
    1112 => [
        'name'    => 'Facility Approved',
        'message' => 'Your Facility <strong>{title}</strong> is open! (<a href="{url}">View Facility</a>)',
        'url'     => 'mustangs',
    ],

    // FACILITY_ART_REJECTED
    1113 => [
        'name'    => 'Facility Not Approved',
        'message' => 'Your art for the Facility <strong>{title}</strong> was not accepted{staff_comments}. You can send another piece. (<a href="{url}">View Herd</a>)',
        'url'     => 'mustangs',
    ],

    // STORY_ART_APPROVED
    1114 => [
        'name'    => 'Story Art Approved',
        'message' => 'Your art for <strong>{title}</strong> was approved, and the story goes on. (<a href="{url}">Continue the Story</a>)',
        'url'     => 'story/{story_id}/play',
    ],

    // STORY_ART_REJECTED
    1115 => [
        'name'    => 'Story Art Not Approved',
        'message' => 'Your art for <strong>{title}</strong> was not accepted{staff_comments}. You can link another piece. (<a href="{url}">Back to the Story</a>)',
        'url'     => 'story/{story_id}/play',
    ],

    // FACILITY_LEVEL_REWARD
    1116 => [
        'name'    => 'Facility Level Reward',
        'message' => 'Your Facility reached <strong>{level_name}</strong>. You received {rewards}. (<a href="{url}">My Facility</a>)',
        'url'     => 'mustangs',
    ],

    // DESIGN_APPROVED_CHANGED
    1117 => [
        'name'    => 'Request Approved With Changes',
        'message' => 'The <a href="{design_url}">request</a> for <a href="{mustang_url}">{name}</a> has been approved. ({changes}.)',
        'url'     => 'designs/approved',
    ],

    // BREEDING_FAILED
    1118 => [
        'name'    => 'Breeding Failed',
        'message' => 'Your breeding has failed due to LWS (Lethal White Syndrome).{items}',
        'url'     => 'mustangs?tab=breeding',
    ],

    // BREEDING_SLOT_OFFERED
    1119 => [
        'name'    => 'Breeding Slot Offered',
        'message' => '<a href="{sender_url}">{sender_name}</a> offered you a breeding slot for <a href="{mustang_url}/breeding-slots">{mustang_name}</a> {price}. (<a href="{url}">My Breeding Slots</a>)',
        'url'     => 'breeding-slots',
    ],

    // BREEDING_SLOT_ACCEPTED
    1120 => [
        'name'    => 'Breeding Slot Accepted',
        'message' => '<a href="{sender_url}">{sender_name}</a> accepted a breeding slot for <a href="{mustang_url}/breeding-slots">{mustang_name}</a>.',
        'url'     => 'breeding-slots',
    ],

    // BREEDING_SLOT_ENDED
    1121 => [
        'name'    => 'Breeding Slot Returned or Declined',
        'message' => '<a href="{sender_url}">{sender_name}</a> {action} a breeding slot for <a href="{mustang_url}/breeding-slots">{mustang_name}</a>.',
        'url'     => 'breeding-slots',
    ],

    // BREEDING_SLOT_USED
    1122 => [
        'name'    => 'Breeding Slot Used',
        'message' => '<a href="{sender_url}">{sender_name}</a> used a breeding slot for <a href="{mustang_url}/breeding-slots">{mustang_name}</a>.',
        'url'     => 'breeding-slots',
    ],

    // GENO_REROLL_FAILED
    1123 => [
        'name'    => 'Foal Re-Roll Failed',
        'message' => 'Your rerolled {geno_id} has failed due to LWS. Your geno has been removed.',
        'url'     => 'mustangs/genos',
    ],
];
