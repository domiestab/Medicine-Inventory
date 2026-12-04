-- Optional demo data for local development (MySQL).
-- Run once on an empty medicines table.
-- All names and prices below are placeholders for demonstration only, not real
-- clinic pricing. Replace them with verified stock before using the app.

INSERT INTO medicines
    (name, generic_name, category, dosage, quantity, price, expiration_date, description)
VALUES
    ('Paracetamol', 'Acetaminophen', 'Analgesic', '500 mg tablet', 120, 4.50,
     DATE_ADD(CURDATE(), INTERVAL 400 DAY), 'For fever and mild pain. Keep in a cool, dry place.'),
    ('Amoxicillin', 'Amoxicillin trihydrate', 'Antibiotic', '500 mg capsule', 8, 12.75,
     DATE_ADD(CURDATE(), INTERVAL 200 DAY), 'Complete the full prescribed course.'),
    ('Cetirizine', 'Cetirizine hydrochloride', 'Antihistamine', '10 mg tablet', 45, 6.25,
     DATE_ADD(CURDATE(), INTERVAL 300 DAY), 'For seasonal allergies and hives.'),
    ('Losartan', 'Losartan potassium', 'Cardiovascular', '50 mg tablet', 6, 18.00,
     DATE_ADD(CURDATE(), INTERVAL 500 DAY), 'Store below 30 degrees Celsius.'),
    ('Metformin', 'Metformin hydrochloride', 'Diabetes', '500 mg tablet', 0, 9.80,
     DATE_ADD(CURDATE(), INTERVAL 250 DAY), 'Reorder soon. Take with meals as prescribed.'),
    ('Omeprazole', 'Omeprazole', 'Gastrointestinal', '20 mg capsule', 60, 15.50,
     DATE_ADD(CURDATE(), INTERVAL 180 DAY), 'Take before breakfast.'),
    ('Salbutamol', 'Salbutamol sulfate', 'Respiratory', '100 mcg inhaler', 4, 320.00,
     DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Emergency bronchodilator. Check the dose counter.'),
    ('Vitamin C', 'Ascorbic acid', 'Vitamin & Supplement', '500 mg tablet', 200, 3.25,
     DATE_ADD(CURDATE(), INTERVAL 600 DAY), 'Daily supplement.'),
    ('Ibuprofen', 'Ibuprofen', 'Analgesic', '200 mg tablet', 9, 5.00,
     DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'Take after food.'),
    ('Saline Solution', 'Sodium chloride 0.9%', 'Other', '500 mL bottle', 30, 45.00,
     DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Sterile irrigation solution. Remove expired stock.'),
    ('Mupirocin', 'Mupirocin', 'Dermatology', '2% ointment 15 g', 12, 210.00,
     DATE_ADD(CURDATE(), INTERVAL 120 DAY), 'Topical antibiotic. For external use only.'),
    ('Oseltamivir', 'Oseltamivir phosphate', 'Antiviral', '75 mg capsule', 3, 480.00,
     DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'For influenza treatment. Prescription only.'),
    ('Ferrous Sulfate', 'Ferrous sulfate', 'Vitamin & Supplement', '325 mg tablet', 75, 4.10,
     DATE_ADD(CURDATE(), INTERVAL 350 DAY), 'Iron supplement. Take with vitamin C if advised.'),
    ('Acyclovir', 'Acyclovir', 'Antiviral', '400 mg tablet', 30, 22.50,
     DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Expired batch. Quarantine and dispose correctly.');
