-- Optional demo data for local development (PostgreSQL).
-- Run once on an empty medicines table.
-- All names and prices below are placeholders for demonstration only, not real
-- clinic pricing. Replace them with verified stock before using the app.

INSERT INTO medicines
    (name, generic_name, category, dosage, quantity, price, expiration_date, description)
VALUES
    ('Paracetamol', 'Acetaminophen', 'Analgesic', '500 mg tablet', 120, 4.50,
     (CURRENT_DATE + INTERVAL '400 days')::date, 'For fever and mild pain. Keep in a cool, dry place.'),
    ('Amoxicillin', 'Amoxicillin trihydrate', 'Antibiotic', '500 mg capsule', 8, 12.75,
     (CURRENT_DATE + INTERVAL '200 days')::date, 'Complete the full prescribed course.'),
    ('Cetirizine', 'Cetirizine hydrochloride', 'Antihistamine', '10 mg tablet', 45, 6.25,
     (CURRENT_DATE + INTERVAL '300 days')::date, 'For seasonal allergies and hives.'),
    ('Losartan', 'Losartan potassium', 'Cardiovascular', '50 mg tablet', 6, 18.00,
     (CURRENT_DATE + INTERVAL '500 days')::date, 'Store below 30 degrees Celsius.'),
    ('Metformin', 'Metformin hydrochloride', 'Diabetes', '500 mg tablet', 0, 9.80,
     (CURRENT_DATE + INTERVAL '250 days')::date, 'Reorder soon. Take with meals as prescribed.'),
    ('Omeprazole', 'Omeprazole', 'Gastrointestinal', '20 mg capsule', 60, 15.50,
     (CURRENT_DATE + INTERVAL '180 days')::date, 'Take before breakfast.'),
    ('Salbutamol', 'Salbutamol sulfate', 'Respiratory', '100 mcg inhaler', 4, 320.00,
     (CURRENT_DATE + INTERVAL '15 days')::date, 'Emergency bronchodilator. Check the dose counter.'),
    ('Vitamin C', 'Ascorbic acid', 'Vitamin & Supplement', '500 mg tablet', 200, 3.25,
     (CURRENT_DATE + INTERVAL '600 days')::date, 'Daily supplement.'),
    ('Ibuprofen', 'Ibuprofen', 'Analgesic', '200 mg tablet', 9, 5.00,
     (CURRENT_DATE + INTERVAL '25 days')::date, 'Take after food.'),
    ('Saline Solution', 'Sodium chloride 0.9%', 'Other', '500 mL bottle', 30, 45.00,
     (CURRENT_DATE - INTERVAL '10 days')::date, 'Sterile irrigation solution. Remove expired stock.'),
    ('Mupirocin', 'Mupirocin', 'Dermatology', '2% ointment 15 g', 12, 210.00,
     (CURRENT_DATE + INTERVAL '120 days')::date, 'Topical antibiotic. For external use only.'),
    ('Oseltamivir', 'Oseltamivir phosphate', 'Antiviral', '75 mg capsule', 3, 480.00,
     (CURRENT_DATE + INTERVAL '60 days')::date, 'For influenza treatment. Prescription only.'),
    ('Ferrous Sulfate', 'Ferrous sulfate', 'Vitamin & Supplement', '325 mg tablet', 75, 4.10,
     (CURRENT_DATE + INTERVAL '350 days')::date, 'Iron supplement. Take with vitamin C if advised.'),
    ('Acyclovir', 'Acyclovir', 'Antiviral', '400 mg tablet', 30, 22.50,
     (CURRENT_DATE - INTERVAL '45 days')::date, 'Expired batch. Quarantine and dispose correctly.');
