<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\StaffMember;
use Illuminate\Database\Seeder;

/** Opening content for a new install. Later runs never overwrite what staff have edited. */
class SiteContentSeeder extends Seeder
{
    private const STAFF = [
        ['nsereko', 'Dr. Christopher Nsereko', 'Physician', 'doctors'],
        ['nandawula', 'Dr. Kevin Nandawula', 'General doctor', 'doctors'],
        ['katongole', 'Dr. Katongole Ben', 'Pediatrician', 'doctors'],
        ['nakibinge', 'Dr. Nakibinge Elvis', 'General doctor', 'doctors'],
        ['angella', 'Angella Namuyomba', 'Midwife', 'nursing'],
        ['amina', 'Amina Sinyooma', 'Nurse', 'nursing'],
        ['cookey', 'Cookey Jewel Pearl', 'Nurse', 'nursing'],
        ['tibitondwa', 'Tibitondwa Tabisa', 'Nurse', 'nursing'],
        ['ayinembabazi', 'Ayinembabazi Catherine', 'Lab technician', 'laboratory'],
        ['najjemba', 'Najjemba Aisha Sasha', 'Lab technician', 'laboratory'],
        ['muhumuza', 'Muhumuza Desire Fred', 'Lab technician', 'laboratory'],
        ['gloria', 'Gloria Nassuna', 'Receptionist', 'support'],
        ['nabukenya', 'Nabukenya Joanita', 'Accountant', 'support'],
        ['otim', 'Otim Moses', 'Askari', 'support'],
    ];

    /** The first three are the featured services. */
    private const DEPARTMENTS = [
        ['physician', 'Physician', 'adult', 'stethoscope', 'Physician', 'Comprehensive medical care for a wide range of health concerns, focusing on diagnosis, treatment and prevention.', ['General health check-ups', 'Hypertension and diabetic care', 'Preventive care and lifestyle advice']],
        ['laboratory', 'Laboratory', 'lab', 'microscope', 'Laboratory tests', 'Examination of body fluids, tissues and organs to detect disease and monitor your health.', ['Blood tests', 'Liver function tests', 'Urine and stool tests']],
        ['pediatrics', 'Pediatrics', 'child', 'baby', 'Pediatric care', 'Specialized care for children, from newborns to adolescents, focusing on growth and development.', ['Vaccinations', 'Growth and development monitoring', 'Nutrition and feeding guidance']],
        ['maternity', 'Maternity', 'maternity', 'pram', 'Prenatal care', 'Specialized care for pregnant women and their babies.', ['Pregnancy', 'Childbirth', 'Postpartum care']],
        ['immunization', 'Immunization', 'immunisation', 'syringe', 'Vaccination', 'Vaccination services to protect your family against infectious diseases.', ['Newborns', 'Children', 'Adults']],
        ['gynecology', 'Gynecology', 'gynaecology', 'bloom', 'Gynecology', 'Specialized care for women’s reproductive health.', ['Gynecological exams', 'Treatment', 'Family planning']],
        ['ecg', 'ECG & ECHO', 'ecg', 'cardio', 'ECG & ECHO', 'Heart care with modern equipment, and a plan that fits you.', ['ECG', 'ECHO', 'Hypertension management']],
        ['general', 'General medicine', 'pharmacy', 'capsule', 'General consultation', 'Everyday medical care, including the diagnosis and treatment of various conditions.', ['Consultation', 'Diagnosis', 'Treatment']],
    ];

    public function run(): void
    {
        if (StaffMember::doesntExist()) {
            foreach (self::STAFF as $position => [$photo, $name, $jobTitle, $group]) {
                StaffMember::create(['name' => $name, 'job_title' => $jobTitle, 'staff_group' => $group, 'photo' => "t-{$photo}.webp", 'position' => $position]);
            }
        }

        if (Department::withTrashed()->doesntExist()) {
            foreach (self::DEPARTMENTS as $position => [$slug, $name, $photo, $picture, $bookingOption, $summary, $offers]) {
                Department::create(['slug' => $slug, 'name' => $name, 'photo' => "{$photo}.webp", 'picture' => $picture, 'booking_option' => $bookingOption, 'summary' => $summary, 'offers' => $offers, 'position' => $position]);
            }
        }
    }
}
