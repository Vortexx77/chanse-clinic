// Invented patients and accounts for the preview. The team and services are the clinic's own, as shown on the website.
const HOUR = 3600e3;
const minutesAgo = minutes => Date.now() - minutes * 60e3;
const dayFrom = days => new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Kampala' }).format(new Date(Date.now() + days * 24 * HOUR));

function makeSample() {
  const visit = (id, name, phone, service, day, slot, status, asked, note = '', handled = null) => ({ id, name, phone, service, day: dayFrom(day), slot, status, asked: minutesAgo(asked), note, handled: handled && { by: handled[0], at: minutesAgo(handled[1]) } });
  const desk = 'Front desk';
  const admin = 'Administrator';
  return {
    visits: [
      visit(1, 'Nakato Brenda', '0700 000 101', 'pediatrics', 0, 'evening', 'requested', 96, 'My daughter is 3. She has had a fever since last night and is not eating well.'),
      visit(2, 'Okot Daniel', '0700 000 102', 'physician', 1, 'morning', 'requested', 54, 'Blood pressure follow-up. I have my old card.'),
      visit(3, 'Achieng Ruth', '0700 000 103', 'maternity', 1, 'afternoon', 'requested', 37),
      visit(4, 'Kato Joseph', '0700 000 104', 'laboratory', 2, 'morning', 'requested', 21, 'Do I need to come without eating?'),
      visit(5, 'Birungi Grace', '0700 000 105', 'immunization', 2, 'morning', 'requested', 6, 'Baby is 6 weeks old.'),
      visit(6, 'Mugisha Alex', '0700 000 106', 'ecg', 0, 'morning', 'completed', 1500, '', [desk, 1440]),
      visit(7, 'Namutebi Shamim', '0700 000 107', 'pediatrics', 0, 'morning', 'confirmed', 1320, 'Second visit for the cough.', [desk, 1290]),
      visit(8, 'Tumusiime Peter', '0700 000 108', 'physician', 0, 'afternoon', 'confirmed', 900, '', [desk, 840]),
      visit(9, 'Nalwanga Faith', '0700 000 109', 'gynecology', 0, 'afternoon', 'confirmed', 820, 'I would prefer a female doctor.', [admin, 800]),
      visit(10, 'Auma Stella', '0700 000 110', 'maternity', 0, 'evening', 'confirmed', 700, '', [desk, 640]),
      visit(11, 'Lubega Isaac', '0700 000 111', 'general', 0, 'night', 'confirmed', 410, 'I finish work at 9 pm.', [desk, 380]),
      visit(12, 'Asiimwe Joan', '0700 000 112', 'laboratory', 1, 'morning', 'confirmed', 1600, '', [desk, 1540]),
      visit(13, 'Ssebunya Mark', '0700 000 113', 'physician', 1, 'evening', 'confirmed', 1250, '', [admin, 1200]),
      visit(14, 'Akello Miriam', '0700 000 114', 'immunization', 2, 'morning', 'confirmed', 2100, 'Twins, both due for the 10-week visit.', [desk, 2000]),
      visit(15, 'Wasswa Henry', '0700 000 115', 'ecg', 4, 'afternoon', 'confirmed', 2600, '', [desk, 2500]),
      visit(16, 'Kyomuhendo Lydia', '0700 000 116', 'general', 5, 'morning', 'confirmed', 2900, '', [desk, 2800]),
      visit(17, 'Opio Samuel', '0700 000 117', 'physician', -1, 'morning', 'completed', 4300, '', [desk, 4200]),
      visit(18, 'Nabirye Esther', '0700 000 118', 'pediatrics', -1, 'afternoon', 'completed', 4500, '', [desk, 4400]),
      visit(19, 'Kizza Ronald', '0700 000 119', 'laboratory', -1, 'evening', 'cancelled', 4600, '', [admin, 4400]),
      visit(20, 'Atim Christine', '0700 000 120', 'gynecology', -2, 'morning', 'completed', 6100, '', [desk, 6000]),
    ],
    team: [
      ['nsereko', 'Dr. Christopher Nsereko', 'Physician', 'doctors'], ['nandawula', 'Dr. Kevin Nandawula', 'General doctor', 'doctors'], ['katongole', 'Dr. Katongole Ben', 'Pediatrician', 'doctors'], ['nakibinge', 'Dr. Nakibinge Elvis', 'General doctor', 'doctors'],
      ['angella', 'Angella Namuyomba', 'Midwife', 'nursing'], ['amina', 'Amina Sinyooma', 'Nurse', 'nursing'], ['cookey', 'Cookey Jewel Pearl', 'Nurse', 'nursing'], ['tibitondwa', 'Tibitondwa Tabisa', 'Nurse', 'nursing'],
      ['ayinembabazi', 'Ayinembabazi Catherine', 'Lab technician', 'laboratory'], ['najjemba', 'Najjemba Aisha Sasha', 'Lab technician', 'laboratory'], ['muhumuza', 'Muhumuza Desire Fred', 'Lab technician', 'laboratory'],
      ['gloria', 'Gloria Nassuna', 'Receptionist', 'support'], ['nabukenya', 'Nabukenya Joanita', 'Accountant', 'support'], ['otim', 'Otim Moses', 'Askari', 'support'],
    ].map(([photo, name, job, group], i) => ({ id: i + 1, name, job, group, photo: `../img/t-${photo}.webp`, visible: true })),
    services: [
      ['physician', 'Physician', 'adult', 'stethoscope', 'Medical care for a wide range of health concerns.', ['General health check-ups', 'Hypertension and diabetic care', 'Preventive care and lifestyle advice']],
      ['laboratory', 'Laboratory', 'lab', 'microscope', 'Tests to detect disease and monitor your health.', ['Blood tests', 'Liver function tests', 'Urine and stool tests']],
      ['pediatrics', 'Pediatrics', 'child', 'baby', 'Care for children, from newborns to adolescents.', ['Vaccinations', 'Growth and development monitoring', 'Nutrition and feeding guidance']],
      ['general', 'General medicine', 'pharmacy', 'capsule', 'Everyday care for various conditions.', ['Consultation', 'Diagnosis', 'Treatment']],
      ['maternity', 'Maternity', 'maternity', 'pram', 'Care for pregnant women and their babies.', ['Pregnancy', 'Childbirth', 'Postpartum care']],
      ['immunization', 'Immunization', 'immunisation', 'syringe', 'Vaccinations that protect your family.', ['Newborns', 'Children', 'Adults']],
      ['gynecology', 'Gynecology', 'gynaecology', 'bloom', 'Care for women’s reproductive health.', ['Gynecological exams', 'Treatment', 'Family planning']],
      ['ecg', 'ECG & ECHO', 'ecg', 'cardio', 'Heart care with modern equipment.', ['ECG', 'ECHO', 'Hypertension management']],
    ].map(([id, name, photo, art, summary, offers]) => ({ id, name, photo: `../img/${photo}.webp`, art, summary, offers, visible: true })),
    accounts: [
      { id: 1, name: 'Administrator', email: 'admin@example.com', role: 'admin', active: true, me: true },
      { id: 2, name: 'Front desk', email: 'frontdesk@example.com', role: 'desk', active: true },
      { id: 3, name: 'Night desk', email: 'nightdesk@example.com', role: 'desk', active: true },
      { id: 4, name: 'Old reception', email: 'reception@example.com', role: 'desk', active: false },
    ],
  };
}
