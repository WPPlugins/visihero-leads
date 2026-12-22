=== VisiHero Leads ===
Tags: contact form 7, crm, leads, enquiries
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send new Contact Form 7 enquiries to a VisiHero pipeline after the form sends its email.

== Description ==

VisiHero Leads connects one Contact Form 7 form to one VisiHero pipeline. When the form reports that it has sent its email, the connector queues the enquiry for delivery. In VisiHero your team can assign it, schedule the next conversation and follow it through to a sale.

Sign in to [VisiHero Leads](https://app.visihero.com/#leads) with Google and create a private pipeline for your business. Only the pipeline owner can create a form key. A Google Business Profile connection is optional.

= External service and data =

The connector uses VisiHero for shared lead storage, follow-ups, activity history and reporting. The site administrator selects a form, provides its private submission key and explicitly enables delivery. Activation alone sends no data.

After a successful submission to that form, WordPress sends an HTTPS POST to https://app.visihero.com/api/leads/intake. The request contains a unique submission ID, name, phone number, email address, message, enquiry page, property label derived from the page path and source. Optional fields can include a landing page, campaign name and ID, source, medium, search term and content. Page URLs exclude query strings and fragments. Ad click IDs can identify a Google Ads enquiry locally. The connector sends the source label and omits the click IDs. The private key authenticates the request.

WordPress stores the key and selected form in site options. Pending enquiries are held in WordPress transients for up to 24 hours. Successful deliveries and exhausted retries clear the corresponding transient. WordPress keeps the latest delivery status and time. Your team manages delivered records in VisiHero. Disconnecting the form stops new transfers. Revoke the key in VisiHero if you no longer use it.

Explain this transfer in your site's privacy notice and collect the permissions you need from visitors. See [VisiHero terms](https://app.visihero.com/terms) and [VisiHero privacy](https://app.visihero.com/privacy).

== Installation ==

1. Install and activate Contact Form 7 and VisiHero Leads.
2. Give your form the fields shown below. Use a required name and phone with country code. Email and message are optional.
3. Open VisiHero Leads, choose the correct business and open Pipeline settings. Under Website enquiries, select Create form key and copy it.
4. In WordPress, open Settings > VisiHero Leads. Choose the form, paste the key, review the transfer details and enable delivery.
5. Send a test enquiry using details you control. Check your form email and the New enquiry stage in VisiHero. The queue runs through WP-Cron, so delivery may wait until the next site visit.

Example form fields:

`[text* your-name maxlength:120]`

`[tel* your-phone maxlength:40 placeholder "+34 600 000 000"]`

`[email your-email maxlength:254]`

`[textarea your-message maxlength:3000]`

`[submit "Send enquiry"]`

== Frequently Asked Questions ==

= Can I use a separate country selector? =

Yes. Use a field named phone-country with a value containing the international dialling code, for example +34. A phone starting with + or 00 takes priority. Use an international number with 7 to 15 digits.

= How do I pass campaign information? =

Populate optional fields named utm_source, utm_medium, utm_campaign, utm_id, utm_term, utm_content and first_landing. The connector also recognises these fields with the se_ prefix. It reads the provided form values and does not install tracking scripts.

= What if delivery fails? =

Check Settings > VisiHero Leads for the most recent delivery status. Check that WP-Cron runs, the selected form uses the documented fields and the key is valid. Failed deliveries are retried up to four times with the same submission ID. The original email is independent of delivery to VisiHero.

= Can I change the destination? =

Disconnect the form and revoke its old key. Create a new key for the desired pipeline and reconnect. Previously queued entries for the old connection will not be forwarded to the new pipeline.

== Changelog ==

= 1.0.1 =
* Added a form selector, an explicit connection step and campaign field aliases.

= 1.0.0 =
* Initial private pilot.
