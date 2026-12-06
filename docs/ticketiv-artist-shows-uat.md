# Ticketiv shows on EljayTunes: UAT pilot (TICK-522)

Default off. In a UAT or staging EljayTunes instance only, set `TICKETIV_UAT_ARTIST_ID` to the independently verified numeric EljayTunes ID already present in Ticketiv’s reviewed UAT mapping. Never set this in a production instance. Do not activate until the Ticketiv UAT deployment and both mappings are verified. Remove the variable and refresh Laravel's cached config to roll back.

The EljayTunes artist page uses a same-origin read-only endpoint after it loads. The server then requests the existing Ticketiv UAT REST route anonymously, with bounded timeouts and no redirects. No cross-product cookies, tokens or database calls are added. The card uses only the title, next start (formatted in the viewer's time zone), and canonical event link. It never claims inventory or sells tickets. Missing shows, unmatched IDs, and upstream failures leave the music page unchanged.

Verify one matched artist with a future public performance, a matched artist with no shows, an unmapped artist, and a simulated upstream failure. Confirm the event link and unchanged listening, and that production makes no request even with the variable set. Venue/local event time, explicit availability, referral parameters and full end-to-end acceptance remain separate; do not infer them from the three-field upstream contract.
