-- Migration script for Bradley monetization features

-- Plans d'abonnement
CREATE TABLE plans_abonnement (
  id SERIAL PRIMARY KEY,
  nom VARCHAR(50) NOT NULL UNIQUE,
  prix_fcfa INTEGER NOT NULL,
  max_annonces INTEGER NOT NULL,
  badge_verifie BOOLEAN DEFAULT FALSE,
  priorite_recherche BOOLEAN DEFAULT FALSE,
  multi_agents BOOLEAN DEFAULT FALSE,
  actif BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Abonnements utilisateurs
CREATE TABLE abonnements_utilisateurs (
  id SERIAL PRIMARY KEY,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  plan_id INTEGER NOT NULL REFERENCES plans_abonnement(id),
  date_debut TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
  date_fin TIMESTAMP WITH TIME ZONE,
  statut VARCHAR(20) DEFAULT 'active', -- active, cancelled, expired
  stripe_subscription_id VARCHAR(255),
  created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Annonces sponsorisées
CREATE TABLE annonces_sponsorisees (
  id SERIAL PRIMARY KEY,
  annonce_id INTEGER NOT NULL REFERENCES listings(id) ON DELETE CASCADE,
  user_id INTEGER NOT NULL REFERENCES users(id),
  duree_jours INTEGER NOT NULL,
  prix_fcfa INTEGER NOT NULL,
  date_debut TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
  date_fin TIMESTAMP WITH TIME ZONE,
  stripe_payment_id VARCHAR(255),
  actif BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Transactions Kapuce (commissions)
CREATE TABLE transactions_kapuce (
  id SERIAL PRIMARY KEY,
  reservation_id INTEGER NOT NULL REFERENCES rentals(id) ON DELETE CASCADE,
  montant_total INTEGER NOT NULL, -- montant payé par le locataire
  commission_locataire DECIMAL(5,2) NOT NULL, -- taux appliqué au locataire
  commission_proprietaire DECIMAL(5,2) NOT NULL, -- taux appliqué au propriétaire
  total_kapuce INTEGER NOT NULL, -- montant perçu par Kapuce
  statut VARCHAR(20) DEFAULT 'pending', -- pending, completed, refunded
  created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Configuration plateforme
CREATE TABLE config_plateforme (
  id SERIAL PRIMARY KEY,
  commissions_actives BOOLEAN DEFAULT FALSE,
  taux_utilisateur DECIMAL(5,2) DEFAULT 3.00,
  taux_etudiant DECIMAL(5,2) DEFAULT 1.50,
  taux_proprietaire DECIMAL(5,2) DEFAULT -5.00,
  taux_agence DECIMAL(5,2) DEFAULT -7.00,
  updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Insert default plans
INSERT INTO plans_abonnement (nom, prix_fcfa, max_annonces, badge_verifie, priorite_recherche, multi_agents) VALUES
('Gratuit', 0, 2, FALSE, FALSE, FALSE),
('Standard', 5000, 10, FALSE, FALSE, FALSE),
('Premium', 15000, -1, TRUE, TRUE, FALSE), -- -1 pour illimité
('Agence Pro', 35000, -1, TRUE, TRUE, TRUE);

-- Insert default config
INSERT INTO config_plateforme (commissions_actives, taux_utilisateur, taux_etudiant, taux_proprietaire, taux_agence) VALUES
(TRUE, 3.00, 1.50, -5.00, -7.00);

-- Demandes de badge vérifié (10 000 FCFA paiement unique)
CREATE TABLE badge_requests (
  id VARCHAR(36) PRIMARY KEY,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  statut VARCHAR(20) DEFAULT 'pending', -- pending, approved, rejected
  created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
  approved_at TIMESTAMP WITH TIME ZONE
);

-- Modifier transactions_kapuce pour stocker les champs renommés
ALTER TABLE transactions_kapuce
  ADD COLUMN IF NOT EXISTS commission_locataire_taux DECIMAL(5,2),
  ADD COLUMN IF NOT EXISTS commission_proprietaire_taux DECIMAL(5,2);

-- Add columns to existing tables
ALTER TABLE users ADD COLUMN IF NOT EXISTS badge_verifie BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS stripe_customer_id VARCHAR(255);

ALTER TABLE listings ADD COLUMN IF NOT EXISTS sponsorise BOOLEAN DEFAULT FALSE;
ALTER TABLE listings ADD COLUMN IF NOT EXISTS sponsorise_jusqua TIMESTAMP WITH TIME ZONE;
ALTER TABLE listings ADD COLUMN IF NOT EXISTS badge_verifie BOOLEAN DEFAULT FALSE;

-- Index pour performances
CREATE INDEX IF NOT EXISTS idx_abonnements_user ON abonnements_utilisateurs(user_id);
CREATE INDEX IF NOT EXISTS idx_sponsored_actif ON annonces_sponsorisees(actif, date_fin);
CREATE INDEX IF NOT EXISTS idx_transactions_statut ON transactions_kapuce(statut);
CREATE INDEX IF NOT EXISTS idx_badge_requests_user ON badge_requests(user_id);