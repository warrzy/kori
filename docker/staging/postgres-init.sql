-- Bases annexes : tests automatisés (Pest) et bout en bout (Playwright).
-- Seules ces bases sont réinitialisées automatiquement ; la base « kori » (recette) ne l'est jamais.
CREATE DATABASE kori_test OWNER kori;
CREATE DATABASE kori_e2e OWNER kori;
