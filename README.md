# Sensei LMS — Smart Course Enroller

Admin tool to bulk-enrol WordPress users into **Sensei LMS** courses by **ID / email / login**.

- Uses Sensei Course Enrolment API (`Sensei_Course_Enrolment::get_course_instance()->enrol($userId)`)
- Falls back to `Sensei_Utils::user_start_course()` on very old Sensei
- Works with the default **course** post type
- No emails, no course edits — just manual enrolment

## Requirements
- WordPress 6.0+
- PHP 7.4+
- Sensei LMS active

## Install
1. Copy the folder `sensei-lms-smart-course-enroller/` into `wp-content/plugins/`
2. Activate plugin in **Plugins**
3. Go to **Dashboard → Course Enroller**, enter user (ID/email/login), check courses, **Enroll**

## Notes
If WooCommerce/Memberships control access, manual enrolment may be overridden by their status (orders, subs, memberships).

## License
MIT
