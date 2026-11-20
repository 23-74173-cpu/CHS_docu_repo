# UIM client presentation scenarios

**Prepared, not runtime verified or authorized.** These scenarios describe the synthetic
fixtures in `ClientDemoSeeder`; they do not authorize seeding, cleanup, or account use.
Existing local development databases are not enabled; review the data guide prerequisites.

1. **Administrator dashboard** — Sign in as Demo Adviser or an executive persona and
   review computed dashboard/analytics data from the seeded requests and documents.
2. **Committee workload** — Compare CFIM, CHEAR, and CADS using the generated workflow
   records and six calendar months of synthetic document submissions. All displayed
   totals and charts should come from the underlying rows and workflow activities.
3. **Project Head submission** — Open the CFIM draft request and demonstrate assignment
   to its selected reviewer. The fixture also includes examples at later stages.
4. **Reviewer and Facilitating Officer workflow** — Use the generated pending-review,
   pending-approval, approved, and declined examples. Keep one pending example for a
   live transition only after the environment is approved.
5. **Documents Workspace** — Browse the DEMO Approved Records, DEMO Review Queue, and
   DEMO Working Drafts folders for each committee. The shared area includes a synthetic
   joint-resource folder visible through an explicit expiring committee grant.
6. **Document review and versions** — Compare the 36 synthetic records across all six
   supported states. Open one of three controlled revision examples to show the
   immutable approved version and the newer version moving through the real submission,
   review, and approval services. All file contents are synthetic.
7. **Cross-committee access request** — Show the pending CHEAR-to-CFIM access request,
   an approved request/share, a declined request, and the accepted offer. Explain that
   the separate CFIM-to-CADS document grant and expired share. Folder access and
   document access are independent grants.
8. **Committee requests** — Show the three implemented request kinds represented by
   the data: funds, assistance, and tracking. Statuses include draft/pending stages,
   approval, and decline.
9. **Guest request handling** — Show one pending review, one approved request with a
   delivery grant, and one rejected request. Delivery messages and links are synthetic;
   do not claim real mail delivery.
10. **Public site and CMS** — When supported content keys are empty, show the generated
    fictional published site and a distinct footer draft in the CMS. Existing content
    rows are preserved; a prefilled site may therefore have no synthetic CMS entries.
    All demo contacts use reserved addresses and omit real contact-directory links.

## Not covered by this data set

Every supported access-grant expiry/revocation permutation and a rich historical
notification timeline remain outside this dataset. Synthetic notifications stay within
the isolated database; no email or external delivery is performed. The wrapper
intentionally delegates to the existing `DemoDataSeeder`, uses application workflow
services for document transitions/revisions and folder/document grants, and does not
invent statuses or bypass workflow authorization. Do not promise unlisted examples as
part of this presentation until separately implemented and verified.
