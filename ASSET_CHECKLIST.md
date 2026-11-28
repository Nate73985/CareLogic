# Client asset and launch checklist

- [x] Client supplied the original CareLogic logo (IMG_3595.PNG); installed unchanged as public/images/carelogic-logo.png and active in the shared header and footer.
- [x] Client-supplied Warm Home Care Connection.png installed as public/images/carelogic-home-connection.png for the homepage hero.
- [ ] Authorized mission/about and six service photographs; current placeholders are labeled illustrative stock.
- [x] Client supplied CareLogic Video.mp4; a browser-compatible H.264/AAC web copy is installed at public/videos/carelogic-introduction.mp4 and connected to the homepage player. The original remains untouched in Downloads.
- [x] Video poster extracted from the supplied organization's video at public/images/video-poster.jpg.
- [ ] Authorized WebVTT captions.
- [ ] Confirm provisional contact details before public launch: (617) 336-3144 and 150 Grossman Drive, Suite 203, Braintree, MA 02184. Client supplied these for website use; stored in `src/config/site.ts` and used by the contact page and Google Maps embed. Service area still needs confirmation.
- [ ] Verify service scope, eligibility, availability, and insurance wording with the business.
- [ ] Confirm destination inbox `info@carelogichealth.com` and verified sending domain.
- [ ] After approval, configure and test Resend and the Cloudflare email-only application endpoint with Turnstile. No database or permanent resume storage is used.
- [ ] Approve mailbox/provider retention and restrict application-email access to authorized owners. The Worker does not permanently store resumes.
- [ ] Review application fields against specific roles. Age, driver's-license, and car ownership questions are deliberately omitted pending relevance/legal review; they are not automated filters.
- [ ] Legal review of draft privacy policy and recruitment language.
- [ ] Approved testimonials and explicit publication consent; review component remains hidden in production.
- [ ] Verify all stock subjects/permissions and mobile crops before public launch.
- [ ] Verify real inbox receipt of application PDF and attached resume, acknowledgment sequencing, and failure states using synthetic data.
- [ ] Explicit approval before any publishing, remote push, domain connection, or DNS modification.

Legacy website retrieval timed out during development; no original assets were recovered. The supplied brief is the content source. No founding year, biographies, accreditation, awards, statistics, or patient reviews were invented.
