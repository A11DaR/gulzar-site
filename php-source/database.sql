-- Database for the website of the flower shop "Gulzar"
-- Tables and fields are the same as in the ERD (part 3.4) and the Data Dictionary (part 3.5)
DROP DATABASE IF EXISTS gulzar;
CREATE DATABASE gulzar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gulzar;

CREATE TABLE Customers (
  CustomerID   INT AUTO_INCREMENT PRIMARY KEY,
  FullName     VARCHAR(50)  NOT NULL,
  Phone        CHAR(12)     NOT NULL UNIQUE,
  Email        VARCHAR(50)  NOT NULL UNIQUE,
  PasswordHash CHAR(60)     NOT NULL,
  SavedAddress VARCHAR(100) NULL,
  RegDate      DATE         NOT NULL,
  CHECK (CHAR_LENGTH(FullName) BETWEEN 2 AND 50),
  CHECK (Phone REGEXP '^\\+7[0-9]{10}$'),
  CHECK (Email LIKE '%_@_%._%')
);

CREATE TABLE Occasions (
  OccasionID   TINYINT AUTO_INCREMENT PRIMARY KEY,
  OccasionName VARCHAR(30) NOT NULL UNIQUE,
  CHECK (CHAR_LENGTH(OccasionName) BETWEEN 3 AND 30)
);

CREATE TABLE Bouquets (
  BouquetID   INT AUTO_INCREMENT PRIMARY KEY,
  OccasionID  TINYINT      NOT NULL,
  BouquetName VARCHAR(50)  NOT NULL,
  Price       INT          NOT NULL,
  Size        CHAR(1)      NOT NULL,
  Composition VARCHAR(255) NOT NULL,
  IsAvailable BOOLEAN      NOT NULL DEFAULT 1,
  FOREIGN KEY (OccasionID) REFERENCES Occasions(OccasionID),
  CHECK (Price BETWEEN 1000 AND 300000),
  CHECK (Size IN ('S','M','L')),
  CHECK (CHAR_LENGTH(BouquetName) BETWEEN 3 AND 50),
  CHECK (IsAvailable IN (0,1))
);

CREATE TABLE Staff (
  StaffID      TINYINT AUTO_INCREMENT PRIMARY KEY,
  StaffName    VARCHAR(50) NOT NULL,
  Role         VARCHAR(10) NOT NULL,
  Login        VARCHAR(20) NOT NULL UNIQUE,
  PasswordHash CHAR(60)    NOT NULL,
  CHECK (Role IN ('owner','florist','courier')),
  CHECK (Login REGEXP '^[A-Za-z0-9_]{4,20}$')
);

CREATE TABLE Orders (
  OrderID         INT AUTO_INCREMENT PRIMARY KEY,
  CustomerID      INT          NOT NULL,
  StaffID         TINYINT      NULL,
  OrderDateTime   DATETIME     NOT NULL,
  DeliveryDate    DATE         NOT NULL,
  TimeSlot        CHAR(11)     NOT NULL,
  DeliveryAddress VARCHAR(100) NOT NULL,
  RecipientPhone  CHAR(12)     NOT NULL,
  PostcardText    VARCHAR(200) NULL,
  TotalPrice      INT          NOT NULL,
  Status          VARCHAR(10)  NOT NULL DEFAULT 'new',
  FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID),
  FOREIGN KEY (StaffID)    REFERENCES Staff(StaffID),
  CHECK (TimeSlot IN ('09:00-11:00','11:00-13:00','13:00-15:00','15:00-17:00','17:00-19:00','19:00-21:00')),
  CHECK (Status IN ('new','paid','ready','delivered','cancelled')),
  CHECK (TotalPrice > 0),
  CHECK (RecipientPhone REGEXP '^\\+7[0-9]{10}$'),
  INDEX idx_slot (DeliveryDate, TimeSlot)
);

CREATE TABLE OrderItems (
  OrderItemID INT AUTO_INCREMENT PRIMARY KEY,
  OrderID     INT     NOT NULL,
  BouquetID   INT     NOT NULL,
  Quantity    TINYINT NOT NULL,
  ItemPrice   INT     NOT NULL,
  FOREIGN KEY (OrderID)   REFERENCES Orders(OrderID),
  FOREIGN KEY (BouquetID) REFERENCES Bouquets(BouquetID),
  CHECK (Quantity BETWEEN 1 AND 10),
  CHECK (ItemPrice BETWEEN 1000 AND 300000)
);

CREATE TABLE Payments (
  PaymentID     INT AUTO_INCREMENT PRIMARY KEY,
  OrderID       INT         NOT NULL UNIQUE,
  Method        VARCHAR(15) NOT NULL,
  Amount        INT         NOT NULL,
  PaymentStatus VARCHAR(10) NOT NULL DEFAULT 'pending',
  PaidAt        DATETIME    NULL,
  FOREIGN KEY (OrderID) REFERENCES Orders(OrderID),
  CHECK (Method IN ('Kaspi Pay','Bank card','Kaspi transfer')),
  CHECK (PaymentStatus IN ('pending','confirmed','failed'))
);

-- ---------- Test data ----------
INSERT INTO Occasions (OccasionName) VALUES ('Birthday'),('8 March'),('Wedding'),('Just because');

INSERT INTO Bouquets (OccasionID,BouquetName,Price,Size,Composition,IsAvailable) VALUES
(2,'Pink Morning',18500,'M','15 pink roses, eucalyptus, craft paper',1),
(4,'Spring Sun',12000,'S','11 yellow tulips, green ribbon',0),
(3,'White Cloud',24000,'L','21 white roses, gypsophila',1),
(1,'Berry Mix',15500,'M','Red roses, pink chrysanthemums, berries',1),
(2,'Tender Peony',29000,'L','9 pink peonies, eucalyptus',1),
(4,'Lilac Dream',13500,'S','Lilac eustoma, lavender',1),
(1,'Sunny Day',9500,'S','5 sunflowers, chamomile',1),
(3,'Royal Red',45000,'L','51 red roses in a box',1);

-- Add staff accounts using password_hash() in PHP before production use.
