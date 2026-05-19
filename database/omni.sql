-- ═══════════════════════════════════════════════════════════════════════════
-- OMNI DATABASE – MAROC PC – SCHÉMA COMPLET
-- ═══════════════════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS omni
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE omni;

-- ─── 1. ADMINISTRATEURS ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS administrateurs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100)        NOT NULL,
    prenom          VARCHAR(100)        NOT NULL,
    email           VARCHAR(191) UNIQUE NOT NULL,
    password_hash   VARCHAR(255)        NOT NULL,
    totp_secret     VARCHAR(64),
    last_login      DATETIME,
    login_attempts  TINYINT UNSIGNED DEFAULT 0,
    locked_until    DATETIME,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── 2. CLIENTS ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS clients (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100)        NOT NULL,
    prenom          VARCHAR(100)        NOT NULL,
    email           VARCHAR(191) UNIQUE NOT NULL,
    password_hash   VARCHAR(255),
    telephone       VARCHAR(30),
    pays_code       VARCHAR(5) DEFAULT '+212',
    avatar_url      VARCHAR(500),
    oauth_provider  ENUM('google','linkedin','email') DEFAULT 'email',
    oauth_id        VARCHAR(255),
    is_premium      TINYINT(1) DEFAULT 0,
    premium_since   DATETIME,
    premium_expires DATETIME,
    discord_addon   TINYINT(1) DEFAULT 0,
    points          INT UNSIGNED DEFAULT 0,
    email_verified  TINYINT(1) DEFAULT 0,
    phone_verified  TINYINT(1) DEFAULT 0,
    email_token     VARCHAR(128),
    sms_token       VARCHAR(10),
    reset_token     VARCHAR(128),
    reset_expires   DATETIME,
    login_attempts  TINYINT UNSIGNED DEFAULT 0,
    locked_until    DATETIME,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── 3. SESSIONS ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sessions_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type   ENUM('client','admin') NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    ip_address  VARCHAR(45),
    user_agent  TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── 4. PRODUCTOX – Catégories ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories_produits (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_fr      VARCHAR(100) NOT NULL,
    nom_en      VARCHAR(100),
    nom_ar      VARCHAR(100),
    nom_es      VARCHAR(100),
    slug        VARCHAR(120) UNIQUE NOT NULL,
    icone       VARCHAR(50),
    ordre       TINYINT UNSIGNED DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO categories_produits (nom_fr,nom_en,nom_ar,nom_es,slug,icone,ordre) VALUES
('PC Fixe','Desktop PC','كمبيوتر مكتبي','PC de Escritorio','pc-fixe','🖥️',1),
('PC Portable','Laptop','لابتوب','Portátil','pc-portable','💻',2),
('PC Gaming','Gaming PC','كمبيوتر جيمنج','PC Gaming','pc-gaming','🎮',3),
('Écrans','Monitors','شاشات','Monitores','ecrans','🖥',4),
('Claviers','Keyboards','لوحات مفاتيح','Teclados','claviers','⌨️',5),
('Souris','Mice','ماوس','Ratones','souris','🖱️',6),
('Casques','Headsets','سماعات','Auriculares','casques','🎧',7),
('Composants','Components','مكونات','Componentes','composants','⚙️',8),
('Logiciels','Software','برامج','Software','logiciels','📦',9),
('Licences','Licenses','تراخيص','Licencias','licences','🔑',10);

-- ─── 5. MATÉRIEL / PRODUITS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS materiel (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categorie_id        INT UNSIGNED,
    nom                 VARCHAR(255)       NOT NULL,
    description_courte  TEXT,
    description_longue  LONGTEXT,
    specs_techniques    JSON,
    prix_achat          DECIMAL(10,2)      NOT NULL DEFAULT 0.00,
    prix_vente          DECIMAL(10,2)      NOT NULL,
    stock               INT UNSIGNED       DEFAULT 0,
    seuil_alerte        INT UNSIGNED       DEFAULT 5,
    couleurs_dispo      JSON,
    image_principale    VARCHAR(500),
    images_galerie      JSON,
    marque              VARCHAR(100),
    modele              VARCHAR(100),
    garantie_mois       TINYINT UNSIGNED   DEFAULT 12,
    note_moyenne        DECIMAL(3,2)       DEFAULT 0.00,
    nb_avis             INT UNSIGNED       DEFAULT 0,
    visible             TINYINT(1)         DEFAULT 1,
    en_promo            TINYINT(1)         DEFAULT 0,
    prix_promo          DECIMAL(10,2),
    date_fin_promo      DATETIME,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories_produits(id) ON DELETE SET NULL,
    INDEX idx_prix (prix_vente),
    INDEX idx_stock (stock),
    INDEX idx_visible (visible)
) ENGINE=InnoDB;

-- 40 produits réels avec prix marocains
INSERT INTO materiel (categorie_id,nom,description_courte,prix_achat,prix_vente,stock,marque,modele,garantie_mois,specs_techniques) VALUES
(1,'PC Bureau HP ProDesk 400 G7','PC fixe performant Intel Core i5',3200,4200,15,'HP','ProDesk 400 G7',24,'{"cpu":"Intel Core i5-10500","ram":"8GB DDR4","stockage":"256GB SSD","os":"Windows 11 Pro"}'),
(1,'PC Bureau Dell OptiPlex 3080','Bureau compact Dell ultra-fiable',3500,4800,10,'Dell','OptiPlex 3080',24,'{"cpu":"Intel Core i7-10700","ram":"16GB DDR4","stockage":"512GB SSD","os":"Windows 11"}'),
(1,'PC Bureau Lenovo ThinkCentre M720','ThinkCentre robuste pour entreprise',2800,3900,12,'Lenovo','ThinkCentre M720',24,'{"cpu":"Intel Core i5-9400","ram":"8GB DDR4","stockage":"256GB SSD","os":"Windows 10 Pro"}'),
(2,'Laptop HP Pavilion 15','Portable polyvalent 15 pouces',4500,5900,20,'HP','Pavilion 15-eg2',12,'{"cpu":"Intel Core i5-1235U","ram":"8GB","stockage":"512GB SSD","ecran":"15.6 FHD","os":"Windows 11"}'),
(2,'Laptop Dell Inspiron 15 3525','Inspiron AMD Ryzen performant',4200,5500,18,'Dell','Inspiron 15 3525',12,'{"cpu":"AMD Ryzen 5 5625U","ram":"8GB","stockage":"512GB SSD","ecran":"15.6 FHD"}'),
(2,'Laptop Lenovo IdeaPad 3','IdeaPad budget excellent rapport qualité-prix',3500,4700,25,'Lenovo','IdeaPad 3 15ITL6',12,'{"cpu":"Intel Core i3-1115G4","ram":"8GB","stockage":"256GB SSD","ecran":"15.6 HD"}'),
(2,'MacBook Air M2','Apple MacBook Air puce M2',9500,12800,8,'Apple','MacBook Air M2',12,'{"cpu":"Apple M2","ram":"8GB","stockage":"256GB SSD","ecran":"13.6 Liquid Retina"}'),
(2,'Asus VivoBook 15','VivoBook slim et léger',4000,5200,22,'Asus','VivoBook 15 X1502',12,'{"cpu":"Intel Core i5-1235U","ram":"16GB","stockage":"512GB SSD","ecran":"15.6 OLED FHD"}'),
(3,'PC Gaming ASUS ROG Strix G15','Gaming beast RTX 3070',11000,14500,6,'Asus','ROG Strix G15',12,'{"cpu":"AMD Ryzen 9 5900HX","ram":"16GB DDR4","stockage":"1TB NVMe","gpu":"RTX 3070 8GB","ecran":"15.6 QHD 165Hz"}'),
(3,'PC Gaming Lenovo Legion 5 Pro','Legion 5 Pro QHD 165Hz',9500,12500,8,'Lenovo','Legion 5 Pro',12,'{"cpu":"AMD Ryzen 7 5800H","ram":"16GB DDR4","stockage":"512GB NVMe","gpu":"RTX 3060 6GB","ecran":"16 QHD 165Hz"}'),
(3,'PC Gaming MSI Katana GF66','MSI Katana entrée de gamme gaming',6500,8800,12,'MSI','Katana GF66',12,'{"cpu":"Intel Core i7-12650H","ram":"16GB DDR4","stockage":"512GB NVMe","gpu":"RTX 3060 6GB","ecran":"15.6 FHD 144Hz"}'),
(3,'PC Gaming HP Omen 16','HP Omen 16 ultra-puissant',10500,13900,5,'HP','Omen 16',12,'{"cpu":"Intel Core i9-12900H","ram":"32GB DDR5","stockage":"1TB NVMe","gpu":"RTX 3080Ti 16GB","ecran":"16.1 QHD 165Hz"}'),
(4,'Écran Dell 24" FHD IPS','Dell 24 pouces FHD 75Hz IPS',1800,2400,30,'Dell','D2421H',24,'{"taille":"24 pouces","resolution":"1920x1080","panel":"IPS","hz":"75Hz","ports":"HDMI,VGA"}'),
(4,'Écran LG 27" 4K UHD','LG 27 pouces 4K UHD IPS',3500,4800,15,'LG','27UK850-W',24,'{"taille":"27 pouces","resolution":"3840x2160","panel":"IPS","hz":"60Hz","ports":"HDMI,DP,USB-C"}'),
(4,'Écran Samsung 27" Curved Gaming','Samsung curved 27 144Hz VA',2800,3900,20,'Samsung','LC27G55TQWUXEN',24,'{"taille":"27 pouces","resolution":"2560x1440","panel":"VA","hz":"144Hz","courbure":"1000R"}'),
(4,'Écran AOC 24" 144Hz Gaming','AOC gaming 144Hz FHD',2200,2900,25,'AOC','24G2SE',12,'{"taille":"24 pouces","resolution":"1920x1080","panel":"IPS","hz":"144Hz","temps_reponse":"1ms"}'),
(5,'Clavier Logitech MX Keys','MX Keys rétroéclairé multidevice',700,950,40,'Logitech','MX Keys',12,'{"connexion":"Bluetooth+USB","retroeclaire":"oui","multidevice":"3 appareils","os":"Win/Mac/Linux"}'),
(5,'Clavier Mécanique Redragon K552','Redragon gaming mécanique RGB',350,500,50,'Redragon','K552',12,'{"switches":"Red","retroeclaire":"RGB","connexion":"USB","format":"TKL"}'),
(5,'Clavier Gaming HyperX Alloy Origins','HyperX mécanique compact RGB',900,1250,20,'HyperX','Alloy Origins Core',12,'{"switches":"HyperX Red","retroeclaire":"RGB","connexion":"USB-C","format":"TKL"}'),
(6,'Souris Logitech G502 HERO','G502 gaming précision 25600 DPI',600,850,45,'Logitech','G502 HERO',12,'{"dpi":"100-25600","boutons":"11","poids":"121g","connexion":"USB filaire"}'),
(6,'Souris Razer DeathAdder V2','Razer gaming ergonomique',550,780,30,'Razer','DeathAdder V2',12,'{"dpi":"100-20000","boutons":"8","capteur":"Razer Focus+","connexion":"USB"}'),
(6,'Souris sans fil Logitech MX Master 3','MX Master 3 ergonomique pro',850,1150,25,'Logitech','MX Master 3S',12,'{"dpi":"200-8000","connexion":"Bluetooth+USB","autonomie":"70 jours","multidevice":"oui"}'),
(7,'Casque Gaming HyperX Cloud Alpha','HyperX Cloud Alpha confort pro',700,950,30,'HyperX','Cloud Alpha',12,'{"type":"filaire","micro":"détachable","driver":"50mm","compatibilite":"PC,PS,Xbox,Mobile"}'),
(7,'Casque JBL Quantum 800','JBL gaming sans fil ANC',1100,1500,15,'JBL','Quantum 800',12,'{"type":"sans fil","micro":"retractable","anc":"oui","autonomie":"14h","connexion":"2.4GHz+BT"}'),
(7,'Casque Sony WH-1000XM5','Sony ANC premium excellence',2200,2900,10,'Sony','WH-1000XM5',12,'{"type":"sans fil","anc":"classe A","autonomie":"30h","codec":"LDAC","micro":"intégré"}'),
(8,'SSD Samsung 970 EVO Plus 1TB','NVMe M.2 ultra-rapide 3500MB/s',800,1100,40,'Samsung','970 EVO Plus',36,'{"capacite":"1TB","interface":"M.2 NVMe","lecture":"3500MB/s","ecriture":"3300MB/s"}'),
(8,'RAM Corsair Vengeance 16GB DDR4','16GB DDR4 3200MHz gaming',450,620,35,'Corsair','Vengeance LPX',12,'{"capacite":"16GB (2x8GB)","vitesse":"3200MHz","latence":"CL16","type":"DDR4"}'),
(8,'Carte graphique RTX 4060','NVIDIA RTX 4060 8GB GDDR6',4500,5800,8,'NVIDIA/Asus','RTX 4060 TUF OC',24,'{"vram":"8GB GDDR6","bus":"128-bit","ports":"3xDP,HDMI","tdp":"115W"}'),
(8,'Processeur AMD Ryzen 5 7600X','Zen 4 6 cœurs 12 threads',1800,2400,12,'AMD','Ryzen 5 7600X',36,'{"coeurs":"6","threads":"12","base":"4.7GHz","boost":"5.3GHz","socket":"AM5"}'),
(8,'Alimentation Corsair RM750x','80+ Gold modulaire 750W',700,950,20,'Corsair','RM750x',60,'{"puissance":"750W","certification":"80+ Gold","modulaire":"oui","ventilateur":"135mm"}'),
(8,'Carte mère Asus ROG Strix B550-F','B550 ATX WiFi PCIe 4.0',1500,2100,10,'Asus','ROG Strix B550-F',36,'{"socket":"AM4","format":"ATX","chipset":"B550","wifi":"WiFi 6","m2":"2 slots"}'),
(8,'Boîtier PC NZXT H510','H510 mid-tower élégant',800,1100,18,'NZXT','H510',24,'{"format":"Mid-Tower","matx":"oui","atx":"oui","usb":"USB-C 3.1","ventilateurs":"2x120mm"}'),
(9,'Microsoft Office 2021 Pro','Suite Office complète perpétuelle',1400,1900,999,'Microsoft','Office 2021 Professional',0,'{"apps":"Word,Excel,PowerPoint,Outlook,Teams","type":"licence perpétuelle","os":"Windows"}'),
(9,'Adobe Creative Cloud 1 an','Toutes les apps Adobe 12 mois',5500,7200,999,'Adobe','Creative Cloud All Apps',0,'{"apps":"Photoshop,Illustrator,Premiere,After Effects...","type":"abonnement 1 an"}'),
(9,'Antivirus Kaspersky 1 an 3PC','Protection totale multi-appareils',350,500,999,'Kaspersky','Total Security',0,'{"appareils":"3","duree":"1 an","fonctions":"antivirus,VPN,parental control"}'),
(10,'Windows 11 Pro OEM','Licence Windows 11 Pro authentique',900,1200,999,'Microsoft','Windows 11 Pro OEM',0,'{"type":"OEM","version":"Professionnel","livraison":"clé email","activation":"en ligne"}'),
(10,'Microsoft Office 365 Business','Office 365 Business 1 utilisateur 1 an',700,950,999,'Microsoft','Office 365 Business',0,'{"type":"abonnement 1 an","stockage":"1TB OneDrive","apps":"Web+Desktop"}'),
(8,'Webcam Logitech C920 HD Pro','1080p 30fps autofocus professionnel',600,850,25,'Logitech','C920 HD Pro',12,'{"resolution":"1080p","fps":"30","micro":"double stéréo","connexion":"USB"}'),
(8,'Hub USB-C 7 en 1 Anker','Hub multiport Anker PowerExpand',350,500,30,'Anker','PowerExpand 7-in-1',12,'{"ports":"HDMI 4K,3xUSB-A,USB-C PD,SD,MicroSD","puissance_pd":"100W"}'),
(7,'Micro Blue Yeti USB','Microphone condensateur USB pro',900,1250,15,'Blue','Yeti',12,'{"type":"condensateur","connexion":"USB","patterns":"cardio,omni,bidirectionnel,stereo","freq":"20Hz-20kHz"}');

-- ─── 6. AVIS PRODUITS ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS avis_produits (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produit_id  INT UNSIGNED NOT NULL,
    client_id   INT UNSIGNED NOT NULL,
    note        TINYINT UNSIGNED NOT NULL CHECK (note BETWEEN 1 AND 5),
    titre       VARCHAR(255),
    commentaire TEXT,
    verifie     TINYINT(1) DEFAULT 0,
    approuve    TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES materiel(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_avis (produit_id, client_id)
) ENGINE=InnoDB;

-- ─── 7. FORMATIONS ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS formations (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre_fr            VARCHAR(255) NOT NULL,
    titre_en            VARCHAR(255),
    titre_ar            VARCHAR(255),
    titre_es            VARCHAR(255),
    domaine             ENUM('cybersecurite','programmation','ia','data_science','gaming','cloud','devops','design','reseaux','autre') NOT NULL,
    description_fr      LONGTEXT,
    description_en      LONGTEXT,
    niveau              ENUM('debutant','intermediaire','avance','expert') DEFAULT 'debutant',
    duree_heures        SMALLINT UNSIGNED,
    nb_modules          TINYINT UNSIGNED,
    prix                DECIMAL(10,2) NOT NULL,
    image_vignette      VARCHAR(500),
    image_banniere      VARCHAR(500),
    video_intro_url     VARCHAR(500),
    certificat          TINYINT(1) DEFAULT 0,
    bonus_ia_mois       TINYINT UNSIGNED DEFAULT 0,
    formateur_nom       VARCHAR(200),
    formateur_titre     VARCHAR(200),
    note_moyenne        DECIMAL(3,2) DEFAULT 0.00,
    nb_inscrits         INT UNSIGNED DEFAULT 0,
    visible             TINYINT(1) DEFAULT 1,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO formations (titre_fr,domaine,description_fr,niveau,duree_heures,nb_modules,prix,certificat,bonus_ia_mois,formateur_nom,formateur_titre) VALUES
('Cybersécurité Fondamentale','cybersecurite','Maîtrisez les bases de la cybersécurité : protocoles réseau, cryptographie, vulnérabilités OWASP et premiers outils de pentest.','debutant',40,10,800,1,2,'Dr. Youssef Rachidi','Docteur en Sécurité Informatique – ENSIAS'),
('Ethical Hacking & Pentest','cybersecurite','Formation avancée en hacking éthique : Kali Linux, Metasploit, reconnaissance, exploitation et rapport professionnel.','avance',60,15,1500,1,3,'Dr. Amal Benali','Experte en Cybersécurité Offensive'),
('Développement Web Full Stack','programmation','HTML, CSS, JavaScript, PHP, MySQL : créez des applications web complètes et responsives de A à Z.','intermediaire',80,20,1200,1,2,'Prof. Karim Daoudi','Ingénieur Full Stack Senior'),
('Python pour la Data Science','ia','NumPy, Pandas, Matplotlib, Scikit-learn : analysez des données réelles et construisez vos premiers modèles ML.','intermediaire',60,15,1100,1,3,'Dr. Sara Alami','Docteure en Machine Learning – UM6P'),
('Intelligence Artificielle & Deep Learning','ia','Réseaux de neurones, TensorFlow, PyTorch, CNNs, NLP : plongez dans le deep learning moderne.','avance',90,22,2000,1,6,'Dr. Omar Tahiri','PhD AI – Université de Bordeaux'),
('DevOps & Cloud AWS','cloud','Docker, Kubernetes, CI/CD, AWS : déployez des applications scalables dans le cloud.','intermediaire',70,18,1800,1,3,'Ing. Nadia Benchekroun','Architecte Cloud AWS Certified'),
('React & Next.js Moderne','programmation','Composants, hooks, state management, SSR, déploiement : maîtrisez l'écosystème React 2024.','intermediaire',55,14,1000,1,2,'Dr. Mehdi Fassi','Développeur Senior React/Next'),
('Android & iOS Development','programmation','Flutter et React Native : créez des apps mobiles cross-platform professionnelles.','intermediaire',65,16,1300,1,2,'Ing. Fatima Zahra','Mobile Developer Expert'),
('Base de Données & SQL Avancé','data_science','SQL, procédures stockées, optimisation, NoSQL (MongoDB) et administration de bases de données.','intermediaire',45,12,900,1,2,'Dr. Hassan Ziani','DBA & Data Engineer'),
('Game Development avec Unity','gaming','C#, Unity 3D, physique, animations, UI et publication de jeux multiplateformes.','debutant',75,18,1400,1,2,'Ing. Yassine Amrani','Game Developer Unity Certified'),
('Machine Learning Avancé','ia','Algorithmes supervisés/non-supervisés, réduction de dimension, séries temporelles et déploiement MLOps.','avance',80,20,1700,1,6,'Dr. Leila Tazi','Chercheure ML – Mohammed VI Polytechnic'),
('Cybersécurité Cloud & Zero Trust','cybersecurite','Architecture Zero Trust, SIEM, SOC, threat hunting dans les environnements cloud hybrides.','expert',70,17,2200,1,3,'Dr. Anas Berrada','CISO & Formateur Expert'),
('Développement API REST & GraphQL','programmation','Conception, développement et sécurisation d''APIs modernes avec Node.js, FastAPI et GraphQL.','intermediaire',50,13,1000,1,2,'Ing. Rim El Ouazzani','Backend Engineer Senior'),
('Data Engineering & Big Data','data_science','Apache Spark, Hadoop, Kafka, pipelines de données et architecture data lakehouse.','avance',85,21,2000,1,3,'Dr. Soufiane Mrabti','Data Engineer – OCP Analytics'),
('UX/UI Design Professionnel','design','Figma, design systems, wireframing, prototypage et tests utilisateurs pour créer des expériences mémorables.','debutant',50,12,900,1,2,'Mme Khadija Bouchama','UX Designer Senior – Agence Digit'),
('Réseaux Cisco & Cybersécurité','reseaux','CCNA préparation : routage, switching, VLANs, ACLs et sécurité réseau avec GNS3.','intermediaire',65,16,1200,1,2,'Dr. Brahim Kettani','CCIE Instructor – Cisco Academy Maroc'),
('Blockchain & Web3 Development','programmation','Solidity, Ethereum, smart contracts, DeFi et développement d''applications décentralisées.','avance',60,15,1600,1,3,'Ing. Zakaria Filali','Blockchain Developer & Consultant'),
('Administration Linux & Shell','reseaux','Ubuntu, CentOS, scripting Bash, systemd, sécurisation de serveurs et administration distante.','intermediaire',55,14,950,1,2,'Ing. Houda Sabri','Administratrice Linux Senior'),
('Analyse Financière & Python','data_science','Pandas pour la finance, algorithmes de trading, visualisation et prédiction de marchés.','intermediaire',50,12,1100,1,2,'Dr. Meryem Lahlou','Quant Analyst & Data Scientist'),
('Freelance IT & Entrepreneuriat','autre','Créez votre activité freelance en IT : prospection, devis, gestion client et croissance.','debutant',30,8,600,0,0,'M. Tariq Souissi','Coach Business & Freelance Expert');

-- ─── 8. FORMATIONS – Modules et Contenu ────────────────────────────────────
CREATE TABLE IF NOT EXISTS formation_modules (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    formation_id    INT UNSIGNED NOT NULL,
    titre_fr        VARCHAR(255) NOT NULL,
    description_fr  TEXT,
    ordre           TINYINT UNSIGNED,
    duree_min       SMALLINT UNSIGNED,
    FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS formation_inscriptions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    formation_id    INT UNSIGNED NOT NULL,
    client_id       INT UNSIGNED NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    progression     TINYINT UNSIGNED DEFAULT 0,
    certificat_url  VARCHAR(500),
    FOREIGN KEY (formation_id) REFERENCES formations(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id)    REFERENCES clients(id)    ON DELETE CASCADE,
    UNIQUE KEY unique_inscription (formation_id, client_id)
) ENGINE=InnoDB;

-- ─── 9. KIMOX – Offres télécom ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS kimox_produits (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('sim_prepayee','sim_postpayee','forfait_mobile','wifi_fixe','cable','equipement') NOT NULL,
    nom             VARCHAR(255) NOT NULL,
    description     TEXT,
    prix            DECIMAL(10,2) NOT NULL,
    details         JSON,
    image           VARCHAR(500),
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO kimox_produits (type,nom,description,prix,details) VALUES
('sim_prepayee','Carte SIM Kimox Starter','SIM prépayée marocaine +212, activation immédiate',29,'{"data":"1GB","validite":"30 jours","appels":"100 min Maroc","sms":"100 SMS"}'),
('sim_prepayee','Carte SIM Kimox 5Go','SIM prépayée 5GB haute vitesse 4G',49,'{"data":"5GB","validite":"30 jours","appels":"Illimité Maroc","vitesse":"4G"}'),
('sim_prepayee','Carte SIM Kimox 10Go','SIM prépayée 10GB – offerte avec achat PC',79,'{"data":"10GB","validite":"30 jours","appels":"Illimité Maroc","vitesse":"4G+"}'),
('sim_postpayee','Forfait Postpayé Kimox 20Go','SIM postpayée 20GB, facturation mensuelle',99,'{"data":"20GB","appels":"Illimité","sms":"Illimité","engagement":"sans"}'),
('forfait_mobile','Forfait Data Only 15Go','Forfait data seul pour tablette/routeur',79,'{"data":"15GB","validite":"30 jours","type":"data only"}'),
('forfait_mobile','Forfait Illimité Premium','Données illimitées throttlées après 50GB',199,'{"data":"Illimité (50GB full speed)","appels":"Illimité","sms":"Illimité"}'),
('wifi_fixe','WiFi Maison 25 Mbps','Internet fixe sans fil, installation incluse',200,'{"debit":"25 Mbps","type":"sans fil","installation":"gratuite","engagement":"sans"}'),
('wifi_fixe','Fibre Optique 100 Mbps','Fibre optique symétrique, livraison + installation offertes',500,'{"debit":"100 Mbps symétrique","type":"fibre optique","installation":"gratuite","livraison":"gratuite","engagement":"sans"}'),
('cable','Câble Ethernet Cat6 1m','Câble réseau RJ45 Cat6 1 mètre',25,'{"longueur":"1m","categorie":"Cat6","debit":"1Gbps"}'),
('cable','Câble Ethernet Cat6 5m','Câble réseau RJ45 Cat6 5 mètres',45,'{"longueur":"5m","categorie":"Cat6","debit":"1Gbps"}'),
('cable','Câble Coaxial 10m','Câble coaxial RG6 pour antenne/satellite',60,'{"longueur":"10m","type":"RG6","impedance":"75 ohm"}'),
('cable','Câble Fibre Optique SC-SC 3m','Patch câble fibre optique monomode',90,'{"longueur":"3m","connecteurs":"SC-SC","type":"monomode OS2"}'),
('equipement','Switch Réseau 8 Ports 1Gbps','Switch non manageable 8 ports gigabit',350,'{"ports":"8x RJ45 Gigabit","vitesse":"1Gbps","alimentation":"externe"}'),
('equipement','Switch 24 Ports TP-Link','Switch 24 ports pour entreprise',950,'{"ports":"24x RJ45 Gigabit","rackable":"1U","alimentation":"interne"}'),
('equipement','Routeur WiFi 6 TP-Link','AX1800 WiFi 6 dual-band routeur',650,'{"wifi":"WiFi 6 AX1800","bandes":"2.4GHz+5GHz","ports":"4x LAN Gigabit","mu-mimo":"oui"}'),
('equipement','Routeur 4G LTE Huawei','Routeur 4G avec slot SIM, hotspot mobile',800,'{"4g":"LTE Cat4","wifi":"WiFi 5","batterie":"3000mAh","sim":"nano-SIM"}'),
('equipement','Point d\'Accès WiFi 6 Ubiquiti','AP pro intérieur WiFi 6 POE',1200,'{"wifi":"WiFi 6","bandes":"dual","alimentation":"POE","portee":"250m2"}');

-- ─── 10. COMMANDES ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS commandes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id           INT UNSIGNED NOT NULL,
    statut              ENUM('en_attente','confirmee','en_preparation','expediee','livree','annulee','remboursee') DEFAULT 'en_attente',
    mode_paiement       ENUM('carte','paypal','crypto','premium') DEFAULT 'carte',
    sous_total          DECIMAL(10,2) NOT NULL,
    frais_livraison     DECIMAL(10,2) DEFAULT 0.00,
    pourboire           DECIMAL(10,2) DEFAULT 0.00,
    remise              DECIMAL(10,2) DEFAULT 0.00,
    total               DECIMAL(10,2) NOT NULL,
    adresse_livraison   JSON,
    notes               TEXT,
    facture_pdf         VARCHAR(500),
    date_commande       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_livraison_est  DATE,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    INDEX idx_statut (statut),
    INDEX idx_date (date_commande)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commande_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id     INT UNSIGNED NOT NULL,
    service_type    ENUM('productox','formationox','kimox','gamejobox','outfitox','creatbox') NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    quantite        SMALLINT UNSIGNED DEFAULT 1,
    prix_unitaire   DECIMAL(10,2) NOT NULL,
    couleur         VARCHAR(50),
    options_json    JSON,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 11. PROMOTIONS ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS promotions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(50) UNIQUE,
    nom             VARCHAR(255) NOT NULL,
    description     TEXT,
    type            ENUM('pourcentage','montant_fixe','livraison_gratuite') NOT NULL,
    valeur          DECIMAL(10,2) NOT NULL,
    date_debut      DATETIME,
    date_fin        DATETIME,
    usage_max       INT UNSIGNED,
    usage_count     INT UNSIGNED DEFAULT 0,
    services        JSON,
    active          TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO promotions (code,nom,type,valeur,date_fin,active) VALUES
('WELCOME10','Bienvenue -10%','pourcentage',10,'2099-12-31',1),
('GAMING20','Gaming -20%','pourcentage',20,'2025-12-31',1),
('LIVRAISON0','Livraison Gratuite','livraison_gratuite',0,'2025-06-30',1);

-- ─── 12. POINTS DE FIDÉLITÉ ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS fidelite_transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED NOT NULL,
    points          INT NOT NULL,
    type            ENUM('gain','utilise','expiration','bonus') NOT NULL,
    ref_commande    INT UNSIGNED,
    description     VARCHAR(255),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id)     REFERENCES clients(id)   ON DELETE CASCADE,
    FOREIGN KEY (ref_commande)  REFERENCES commandes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── 13. GAME JOBOX ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS gamejobox_jeux (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(255) NOT NULL,
    genre           VARCHAR(100),
    description_fr  LONGTEXT,
    prix            DECIMAL(10,2) NOT NULL,
    image           VARCHAR(500),
    trailer_url     VARCHAR(500),
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO gamejobox_jeux (nom,genre,description_fr,prix) VALUES
('NeuroHack Exodus','Cyber-RPG Tactique','Infiltrez des mégacorps dans un monde neural interconnecté. Des choix éthiques lourds et des combats tactiques au tour par tour vous attendent dans ce RPG dystopique.',299),
('Aether Drift','Course Anti-Gravité','Pilotez des vaisseaux dans des canyons célestes avec des circuits dynamiques et un mode multijoueur intense. La vitesse n''a jamais été aussi addictive.',249),
('Silent Veil','Infiltration Horrifique','Agent spectral manipulant les ombres, neutralisez des menaces paranormales dans des manoirs hantés. La peur est votre alliée.',279),
('Genesis Forge','Sandbox Créatif','Bâtissez des mondes vivants avec une IA évolutive. Créez des civilisations et regardez-les prospérer ou s''effondrer selon vos décisions.',329),
('Chrono Clash','FPS Temporel','Combats multijoueurs à travers les époques, armes anachroniques et champs de bataille déformés par les paradoxes temporels.',269);

CREATE TABLE IF NOT EXISTS gamejobox_salles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED,
    nb_pc           SMALLINT UNSIGNED NOT NULL,
    gamme_pc        ENUM('standard','premium','ultra') DEFAULT 'premium',
    avec_fauteuils  TINYINT(1) DEFAULT 1,
    design_interieur TINYINT(1) DEFAULT 1,
    billetterie     TINYINT(1) DEFAULT 1,
    infra_reseau    TINYINT(1) DEFAULT 1,
    budget_total    DECIMAL(15,2),
    statut          ENUM('devis','en_cours','livre') DEFAULT 'devis',
    notes           TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── 14. OUTFITOX ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS outfitox_produits (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('tshirt','pantalon','spadrille','casquette') NOT NULL,
    nom             VARCHAR(255) NOT NULL,
    description     TEXT,
    prix            DECIMAL(10,2) NOT NULL,
    couleurs        JSON,
    tailles         JSON,
    image           VARCHAR(500),
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO outfitox_produits (type,nom,description,prix,couleurs,tailles) VALUES
('tshirt','T-Shirt Maroc PC Classic','T-shirt coton premium Maroc PC, logo brodé',100,'["blanc","blanc cassé"]','["XS","S","M","L","XL","XXL"]'),
('tshirt','T-Shirt Maroc PC Futuriste','T-shirt design futuriste édition limitée',120,'["blanc","blanc cassé"]','["XS","S","M","L","XL","XXL"]'),
('pantalon','Pantalon Maroc PC Jogging','Pantalon confort logo discret',150,'["blanc","blanc cassé"]','["XS","S","M","L","XL","XXL"]'),
('spadrille','Spadrilles Maroc PC','Espadrilles été siglées Maroc PC',300,'["blanc","blanc cassé"]','["36","37","38","39","40","41","42","43","44","45","46"]'),
('casquette','Casquette Maroc PC Snapback','Casquette ajustable logo Maroc PC',80,'["blanc","blanc cassé"]','["33","34","35","36","37","38"]');

-- ─── 15. CREATBOX ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS creatbox_sites_prets (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(255) NOT NULL,
    secteur         VARCHAR(100),
    description     LONGTEXT,
    fonctionnalites JSON,
    prix            DECIMAL(10,2) NOT NULL,
    images          JSON,
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO creatbox_sites_prets (nom,secteur,description,prix) VALUES
('ParfumPrivé','Parfumerie haut de gamme','Boutique luxueuse avec gestion de commandes, fiches produits détaillées et blog éditorial. Design élégant adapté à la parfumerie premium.',4500),
('TechGear Maroc','Accessoires tech','Site e-commerce moderne avec filtres avancés, comparateur de produits et panier fluide. Idéal pour vendre des accessoires technologiques.',3800),
('SnackBox','Snacking & Livraison','Catalogue de snacks gourmands, commande en ligne simple et suivi de commande en temps réel. UI colorée et appétissante.',3500),
('GreenArtisan','Produits écologiques','Boutique artisanat durable avec espace producteurs, avis clients et certification eco. Design naturel et apaisant.',4000),
('DigitAcademy','Formation en ligne','Plateforme de présentation de formations courtes avec inscription, espace apprenant et gestion des certificats.',5000);

CREATE TABLE IF NOT EXISTS creatbox_sites_mesure (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            VARCHAR(50) NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    description     TEXT,
    fonctionnalites TEXT,
    prix            DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

INSERT INTO creatbox_sites_mesure (type,nom,description,fonctionnalites,prix) VALUES
('starter','Starter','Site vitrine 1 page responsive','Responsive design, formulaire de contact, hébergement conseillé',500),
('business','Business','Site multi-pages avec blog','Multi-pages, blog intégré, galerie, formulaires avancés',800),
('ecom_basic','E-commerce Basic','Boutique ≤20 produits','Catalogue ≤20 produits, panier, paiement en ligne',2000),
('ecom_pro','E-commerce Pro','Boutique avancée avec stock','Gestion stock illimitée, comptes clients, codes promo, suivi',3000),
('plateforme','Plateforme Sur Mesure','Réservation, espace membre','Réservations, espace membre premium, API intégrées',5000),
('complexe','Solution Complexe','Marketplace complète','Marketplace multi-vendeurs, API avancées, dashboard BI',10000);

CREATE TABLE IF NOT EXISTS creatbox_documents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('cv','rapport_stage','presentation','doctorant') NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    prix            DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

INSERT INTO creatbox_documents (type,nom,prix) VALUES
('cv','CV Professionnel',50),
('rapport_stage','Rapport de Stage / PFE',80),
('presentation','Présentation (≤15 slides)',100),
('doctorant','Documents pour Doctorants',150);

CREATE TABLE IF NOT EXISTS creatbox_stages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED NOT NULL,
    domaine         VARCHAR(100),
    niveau          VARCHAR(50),
    localisation    VARCHAR(100),
    statut          ENUM('en_attente','en_cours','trouve','ferme') DEFAULT 'en_attente',
    notes           TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 16. INFORMATOX ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS informatox_articles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre_fr        VARCHAR(255) NOT NULL,
    slug            VARCHAR(300) UNIQUE NOT NULL,
    contenu_fr      LONGTEXT,
    domaine         VARCHAR(100),
    image           VARCHAR(500),
    auteur          VARCHAR(150),
    approuve        TINYINT(1) DEFAULT 1,
    vues            INT UNSIGNED DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS informatox_ressources (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(255) NOT NULL,
    domaine         VARCHAR(100) NOT NULL,
    description     TEXT,
    liens           JSON,
    ordre           TINYINT UNSIGNED DEFAULT 0,
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO informatox_ressources (titre,domaine,description,liens,ordre) VALUES
('Cybersécurité & Hacking Éthique','cybersecurite','Ressources pour apprendre la sécurité offensive et défensive, de débutant à expert certifié.','[{"nom":"OWASP Foundation","url":"https://owasp.org"},{"nom":"Hack The Box","url":"https://www.hackthebox.com"},{"nom":"TryHackMe","url":"https://tryhackme.com"},{"nom":"CVE Database","url":"https://cve.mitre.org"}]',1),
('Développement Web','programmation','Du HTML/CSS aux frameworks modernes, tout pour maîtriser le développement web frontend et backend.','[{"nom":"MDN Web Docs","url":"https://developer.mozilla.org"},{"nom":"W3Schools","url":"https://www.w3schools.com"},{"nom":"CSS-Tricks","url":"https://css-tricks.com"},{"nom":"Dev.to","url":"https://dev.to"}]',2),
('Bases de Données & SQL','data','Maîtrisez SQL, NoSQL et la conception de schémas de bases de données robustes.','[{"nom":"SQLZoo","url":"https://sqlzoo.net"},{"nom":"MongoDB University","url":"https://university.mongodb.com"},{"nom":"PostgreSQL Docs","url":"https://www.postgresql.org/docs"},{"nom":"DB-Engines","url":"https://db-engines.com"}]',3),
('Structures de Données & Algorithmes','algorithmique','Préparez vos entretiens techniques et renforcez vos fondamentaux en algorithmique.','[{"nom":"LeetCode","url":"https://leetcode.com"},{"nom":"HackerRank","url":"https://www.hackerrank.com"},{"nom":"Visualgo","url":"https://visualgo.net"},{"nom":"CP-Algorithms","url":"https://cp-algorithms.com"}]',4),
('Intelligence Artificielle & ML','ia','Apprenez le machine learning, deep learning et l''IA générative avec les meilleures ressources.','[{"nom":"fast.ai","url":"https://www.fast.ai"},{"nom":"Hugging Face","url":"https://huggingface.co"},{"nom":"Papers With Code","url":"https://paperswithcode.com"},{"nom":"Google AI","url":"https://ai.google"}]',5),
('Cloud Computing','cloud','AWS, Azure, GCP et architectures cloud modernes pour des applications scalables.','[{"nom":"AWS Training","url":"https://aws.amazon.com/training"},{"nom":"Google Cloud Skills","url":"https://cloudskillsboost.google"},{"nom":"Microsoft Learn","url":"https://learn.microsoft.com"},{"nom":"Linux Foundation","url":"https://training.linuxfoundation.org"}]',6),
('Fondamentaux Informatique','fondamentaux','Computer Science théorique : systèmes, compilateurs, réseaux, cryptographie.','[{"nom":"CS50 Harvard","url":"https://cs50.harvard.edu"},{"nom":"MIT OpenCourseWare","url":"https://ocw.mit.edu"},{"nom":"Khan Academy CS","url":"https://www.khanacademy.org/computing"},{"nom":"Coursera CS","url":"https://www.coursera.org"}]',7),
('Programmation & Langages','langages','Python, JavaScript, Rust, Go, Java : apprenez les langages les plus demandés du marché.','[{"nom":"Python.org Docs","url":"https://docs.python.org"},{"nom":"JavaScript.info","url":"https://javascript.info"},{"nom":"Rust Book","url":"https://doc.rust-lang.org/book"},{"nom":"Go Tour","url":"https://tour.golang.org"}]',8),
('Systèmes d''Exploitation & Réseaux','systemes','Linux, Windows Server, protocoles TCP/IP et administration réseau avancée.','[{"nom":"Linux Journey","url":"https://linuxjourney.com"},{"nom":"NetworkChuck","url":"https://www.youtube.com/@NetworkChuck"},{"nom":"Cisco Learning","url":"https://learningnetwork.cisco.com"},{"nom":"TutorialsPoint","url":"https://www.tutorialspoint.com"}]',9),
('Outils & Plateformes Transversales','outils','Git, Docker, VS Code, Figma et tous les outils incontournables du développeur moderne.','[{"nom":"Git Documentation","url":"https://git-scm.com/doc"},{"nom":"Docker Docs","url":"https://docs.docker.com"},{"nom":"GitHub Learning Lab","url":"https://lab.github.com"},{"nom":"Figma Community","url":"https://www.figma.com/community"}]',10);

CREATE TABLE IF NOT EXISTS informatox_evenements (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(255) NOT NULL,
    institution     VARCHAR(200),
    type            ENUM('conference','atelier','forum','piscine','journee_portes_ouvertes','seminaire','tech_talk') NOT NULL,
    description     TEXT,
    date_evenement  DATE,
    lieu            VARCHAR(255),
    lien_inscription VARCHAR(500),
    image           VARCHAR(500),
    visible         TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO informatox_evenements (nom,institution,type,description,lieu,lien_inscription) VALUES
('Journée Portes Ouvertes EMI 2025','EMI – École Mohammadia d''Ingénieurs','journee_portes_ouvertes','Découvrez les filières d''excellence de l''EMI : informatique, génie électrique, génie civil et plus.','Rabat','https://www.emi.ac.ma'),
('Forum des Lauréats ENSIAS','ENSIAS','forum','Rencontrez des ingénieurs diplômés d''ENSIAS et découvrez les opportunités de carrière en IT au Maroc.','Rabat','https://www.ensias.ma'),
('Piscine & Conférences 1337','École 1337 (42 Network)','piscine','La piscine intensive 1337 : 4 semaines d''immersion totale dans le code. Candidatures ouvertes.','Ben Guerir / Khouribga','https://www.1337.ma'),
('Conférences STEM Al Akhawayn','Université Al Akhawayn','conference','Conférences internationales en sciences, technologies, ingénierie et mathématiques par des experts mondiaux.','Ifrane','https://www.aui.ma'),
('INPT Tech Talks','INPT – Institut National des Postes et Télécommunications','tech_talk','Des experts tech parlent de cybersécurité, IoT, 5G et intelligence artificielle.','Rabat','https://www.inpt.ac.ma'),
('Conférences IT FST Mohammedia','FST Mohammedia','conference','Journées scientifiques sur les systèmes distribués, big data et développement logiciel.','Mohammedia','https://www.fstm.ac.ma'),
('Séminaires & Formations ESI','ESI – École des Sciences de l''Information','seminaire','Séminaires pratiques sur la gestion de l''information, data science et numérique.','Rabat','https://www.esi.ac.ma'),
('Conférences Tech EHTP','EHTP – École Hassania des Travaux Publics','conference','Forum des ingénieurs sur smart cities, réseaux intelligents et transition numérique.','Casablanca','https://www.ehtp.ac.ma');

-- ─── 17. CAFEBOX ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cafebox_groupes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL,
    description     TEXT,
    icone           VARCHAR(10),
    prive           TINYINT(1) DEFAULT 0,
    cree_par        INT UNSIGNED,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cree_par) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO cafebox_groupes (nom,description,icone,prive) VALUES
('Général','Canal principal de la communauté Maroc PC','🏠',0),
('Développeurs Python','Partagez du code, des projets et des ressources Python','🐍',0),
('Gamers Maroc','Gaming, esport, reviews de jeux et salons gaming Maroc','🎮',0),
('Cybersécurité','Hacking éthique, CTF, actualités sécurité','🔐',0),
('Graphisme & Design','UX/UI, Figma, illustrations, inspiration créative','🎨',0),
('Freelance & Business','Conseils business, freelance IT, networking','💼',0),
('IA & Machine Learning','Deep learning, LLMs, projets ML, papers récents','🤖',0),
('Hardware & Gaming PC','Config gaming, overclocking, benchmark, avis','⚙️',0);

CREATE TABLE IF NOT EXISTS cafebox_salons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    groupe_id       INT UNSIGNED NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    description     VARCHAR(255),
    type            ENUM('texte','vocal','annonces') DEFAULT 'texte',
    icone           VARCHAR(10),
    ordre           TINYINT UNSIGNED DEFAULT 0,
    FOREIGN KEY (groupe_id) REFERENCES cafebox_groupes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO cafebox_salons (groupe_id,nom,type,icone,ordre) VALUES
(1,'bienvenue','annonces','📢',1),
(1,'discussion-generale','texte','💬',2),
(1,'annonces-maroc-pc','annonces','📣',3),
(2,'code-python','texte','💻',1),
(2,'projets','texte','🚀',2),
(3,'discussions-jeux','texte','🎮',1),
(3,'salon-vocal-gaming','vocal','🔊',2),
(4,'ctf-challenges','texte','🏆',1),
(4,'outils-securite','texte','🛡️',2);

CREATE TABLE IF NOT EXISTS cafebox_messages (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salon_id        INT UNSIGNED NOT NULL,
    auteur_id       INT UNSIGNED,
    auteur_type     ENUM('client','admin') DEFAULT 'client',
    contenu         TEXT,
    type_media      ENUM('texte','image','video','fichier','vocal') DEFAULT 'texte',
    media_url       VARCHAR(500),
    reponse_a       BIGINT UNSIGNED,
    epingle         TINYINT(1) DEFAULT 0,
    supprime        TINYINT(1) DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (salon_id) REFERENCES cafebox_salons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cafebox_reactions (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_id  BIGINT UNSIGNED NOT NULL,
    client_id   INT UNSIGNED NOT NULL,
    emoji       VARCHAR(10) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reaction (message_id, client_id, emoji),
    FOREIGN KEY (message_id) REFERENCES cafebox_messages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 18. PANIER ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS panier (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED NOT NULL,
    service_type    ENUM('productox','formationox','kimox','gamejobox','outfitox','creatbox') NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    quantite        SMALLINT UNSIGNED DEFAULT 1,
    couleur         VARCHAR(50),
    taille          VARCHAR(20),
    options_json    JSON,
    prix_unitaire   DECIMAL(10,2) NOT NULL,
    added_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 19. ABONNEMENTS PREMIUM ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS paiements_premium (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED NOT NULL,
    montant         DECIMAL(10,2) NOT NULL,
    type            ENUM('premium','discord_addon') DEFAULT 'premium',
    statut          ENUM('en_attente','valide','echec','rembourse') DEFAULT 'en_attente',
    transaction_id  VARCHAR(255),
    carte_last4     VARCHAR(4),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 20. NEWSLETTER ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS newsletter (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(191) UNIQUE NOT NULL,
    active      TINYINT(1) DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── 21. LOGS ACTIVITE ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activite_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type   ENUM('client','admin','visiteur') DEFAULT 'visiteur',
    user_id     INT UNSIGNED,
    action      VARCHAR(100) NOT NULL,
    details     JSON,
    ip          VARCHAR(45),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_type, user_id),
    INDEX idx_action (action),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

-- ─── Insérer un admin par défaut ───────────────────────────────────────────
-- Mot de passe: Admin@MarocPC2025 (à changer immédiatement)
INSERT INTO administrateurs (nom, prenom, email, password_hash) VALUES
('Admin', 'Principal', 'pcmaroc84@gmail.com', '$2y$12$HqcABWeV0TF710pHcjS/4.XPzZb9izP8Nc5M0PlnE0PkJRwlTcx42'),
('Admin', 'MarocPC', 'admin@marocpc.ma', '$2y$12$HqcABWeV0TF710pHcjS/4.XPzZb9izP8Nc5M0PlnE0PkJRwlTcx42');

-- ═══════════════════════════════════════════════════════════════════════════
-- FIN DU SCHÉMA OMNI DATABASE
-- ═══════════════════════════════════════════════════════════════════════════
