=== Webcam Lite for Gravity Forms ===
Contributors: ujw0l
Tags: gravity forms, webcam, camera, photo capture
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add one webcam field to each Gravity Forms form and save the latest captured photo with the submission.

== Description ==

Webcam Lite adds a camera field to Gravity Forms. Visitors can open their camera, take a photo, preview it, and retake or remove it before submitting the form. Each form can contain one Webcam Lite field. Only the latest photo is saved with each entry.

* Add the Webcam Lite field from Advanced Fields.
* Choose whether the photo is required.
* View and download the photo on the Gravity Forms entry detail screen.
* Capture a JPEG up to 1280 pixels on its longest side.

Webcam Lite requires an active copy of Gravity Forms 2.9 or later, a browser with camera support, and HTTPS on live sites. The field does not support conditional logic.

= Need more than one photo? =

Explore these separately sold add-ons.

* [Webcam for Gravity Forms](https://gfaddon.ujwolb.com.np/addon/webcam-for-gravity-forms/) — Add separate webcam fields to the same form.
* [Multi Image Webcam for Gravity Forms](https://gfaddon.ujwolb.com.np/addon/multi-image-webcam-for-gravity-forms/) — Save several photos from one webcam in a single field.
* [Multi Image Cam for Gravity Forms](https://gfaddon.ujwolb.com.np/addon/multi-image-cam-for-gravity-forms/) — Save several photos and switch between available cameras.


= Privacy =

The browser requests camera access when a visitor clicks Open camera. The photo is sent to your WordPress site with the form and stored in the Gravity Forms entry. The plugin does not request microphone access, contact external services, or create a public photo URL. When Gravity Forms permanently deletes the entry, it also deletes the photo stored in that entry.

== Installation ==

1. Install and activate Gravity Forms 2.9 or later.
2. Install and activate Webcam Lite for Gravity Forms.
3. Open a form and add Webcam Lite from Advanced Fields.
4. Save the form and try a capture on its HTTPS page.

== Frequently Asked Questions ==

= Can visitors retake a photo? =

Yes. A successful capture replaces the previous photo. The photo preview is hidden while the camera is open. Closing the camera during a retake restores the previous photo preview.

= Can I export the photos? =

You can download each photo from its entry detail screen. CSV exports and notification merge tags use a photo status instead of embedding an image.

== Screenshots ==

1. The webcam field on desktop, ready for a visitor to open the camera.
2. The webcam field on mobile, with a full-width camera button.

== Changelog ==

= 1.0.5 =
* Linked each paid add-on directly in the readme, field settings, and duplicate-field notice.

= 1.0.4 =
* Preserved the camera controls’ touch targets and focus styles in the Gravity Forms framework theme.

= 1.0.3 =
* Refined the camera field layout and its compatibility with Gravity Forms theme styles.

= 1.0.2 =
* Added a comparison of the three paid webcam add-ons to the field editor and readme.

= 1.0.1 =
* Refined the camera controls, photo preview, and keyboard interaction.

= 1.0.0 =
* Initial release.
