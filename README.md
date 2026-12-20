# Jalsathi
<h1 align="center">Jalsathi</h1>

<h3 align="center">Hackathon Project | Aqua Nexus</h3>

<p align="center">
  <b>Team Name:</b> Aqua Nexus
</p>

<h3 align="center">Team Members</h3>

<p align="center">
  Sanyog Adhikari<br>
  Sabik Maharjan<br>
  Amit Rupakheti<br>
  Nirwan Maharjan
</p>

<p align="center">
  <img src="./Koshi1.jpg" width="400" alt="Jalsathi River">
  <img src="./Koshi2.jpg" width="400" alt="Jalsathi River">
</p>
<p>
# 🌊 JalSathi AI
### Smart Flood Monitoring and Early Warning System

**A student-led hackathon project focused on flood-risk awareness along the Nepal-side banks of the Koshi River.**

---

## 📌 Project Overview

JalSathi AI is a web-based flood monitoring and early-warning prototype designed to help communities understand changing flood-risk conditions along selected monitoring points near the Koshi River in Nepal.

The system presents rainfall measurements, water-level readings, risk classifications and warning messages through an interactive dashboard.

It combines data visualisation, map-based monitoring and rule-based risk classification to demonstrate how technology can support flood awareness and preparedness.

> **Project status:** Working prototype using demonstration data. Live sensor integration and scientifically validated flood prediction are not yet implemented.

---

## 🎯 Problem Statement

Flooding is a recurring natural hazard in Nepal, particularly in communities situated near major rivers such as the Koshi.

People living near riverbanks may face challenges such as:

- Limited access to understandable flood-risk information.
- Difficulty monitoring changing water levels.
- Delayed awareness of potentially dangerous conditions.
- Lack of accessible, location-based monitoring information.
- Difficulty interpreting rainfall and water-level data.

JalSathi AI aims to demonstrate a centralised platform that presents these types of information in a simple and understandable format.

---

## 💡 Our Solution

JalSathi AI provides a central dashboard where users can:

1. View monitoring locations on an interactive map.
2. Check rainfall and water-level readings.
3. Understand the risk classification of each location.
4. View warning messages for higher-risk locations.
5. Analyse rainfall and water-level comparisons.
6. Simulate rising water levels and observe changing risk conditions.
7. Access basic flood-risk and precautionary guidance.

---

## ✨ Key Features

### 1. Flood Monitoring Dashboard
- Displays the total number of monitoring locations.
- Shows LOW, MODERATE, HIGH and CRITICAL risk statistics.
- Presents monitoring information in a structured dashboard.

### 2. Interactive Koshi River Map
- Displays selected monitoring points.
- Uses colour-coded markers to represent risk classifications.
- Provides location details through interactive map popups.
- Allows users to select monitoring points.

### 3. Rainfall and Water-Level Analysis
- Displays rainfall comparisons using bar charts.
- Displays water-level comparisons using bar charts.
- Helps users understand differences between monitoring locations.

### 4. Flood Risk Classification
The prototype uses predefined thresholds to classify flood-risk conditions into four categories:

| Risk Level | Illustrative Conditions |
|---|---|
| LOW | Rainfall below 40 mm and water level below 2.5 m |
| MODERATE | Rainfall at least 40 mm or water level at least 2.5 m |
| HIGH | Rainfall at least 70 mm or water level at least 4 m |
| CRITICAL | Rainfall at least 100 mm or water level at least 5 m |

Higher-priority conditions take precedence.

**Note:** These thresholds are illustrative prototype rules, not officially approved flood-warning thresholds.

### 5. Warning and Alert System
- Displays warnings for HIGH and CRITICAL risk locations.
- Provides location-specific warning messages.
- Updates alerts when simulated readings change.

### 6. Water-Level Rise Simulation
- Simulates an increase in water levels.
- Recalculates risk classifications.
- Updates map markers, statistics, charts and alerts.
- Provides a reset option to restore original demonstration readings.

### 7. Flood Risk and Evacuation Guidance
- Displays precautionary guidance based on the selected risk level.
- Provides basic information about flood preparedness.
- Includes an evacuation information panel.

The current prototype does not contain verified evacuation centres or safe evacuation routes. Users should follow official local-authority instructions during actual emergencies.

### 8. Location-Based Information
- Select locations through the map or monitoring table.
- View rainfall, water level and risk information.
- See corresponding warning and guidance information.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Webpage structure |
| CSS3 | Styling and responsive interface |
| JavaScript | Interactive dashboard functionality |
| PHP | Backend processing |
| MySQL / MariaDB | Database management |
| Leaflet.js | Interactive mapping |
| OpenStreetMap | Map tiles and geographical display |
| Chart.js | Data visualisation |
| XAMPP | Local development environment |
| Git and GitHub | Version control and source-code hosting |

---

## 🏗️ System Architecture

The prototype follows a simple web application architecture:

```text
             USER
               |
               v
       JALSATHI AI WEBSITE
               |
        HTML / CSS / JS
               |
        ----------------
        |              |
        v              v
    PHP BACKEND    LEAFLET MAP
        |
        v
    MYSQL DATABASE
        |
        v
  MONITORING READINGS
        |
        v
  RISK CLASSIFICATION
        |
        v
  DASHBOARD / WARNINGS
```

The frontend displays information, PHP handles backend operations, and MySQL stores monitoring locations and readings.

---

## 🗄️ Database Structure

The project uses a MySQL database named:

`jalsathi_ai`

It contains three main tables.

### 1. locations

Stores monitoring-point information.

| Column | Description |
|---|---|
| id | Unique location ID |
| name | Monitoring location name |
| latitude | Latitude coordinate |
| longitude | Longitude coordinate |
| river | Associated river |
| created_at | Record creation time |

### 2. readings

Stores rainfall, water-level and risk information.

| Column | Description |
|---|---|
| id | Unique reading ID |
| location_id | Associated location |
| rainfall | Rainfall measurement |
| water_level | Water-level measurement |
| risk_level | Calculated risk classification |
| recorded_at | Reading timestamp |

### 3. alerts

Stores warning information.

| Column | Description |
|---|---|
| id | Unique alert ID |
| location_id | Associated location |
| risk_level | Alert risk classification |
| message | Warning message |
| created_at | Alert creation time |

---

## ⚙️ Installation and Setup

Follow these steps to run JalSathi AI locally.

### Requirements

- Windows, Linux or macOS
- XAMPP
- PHP
- MySQL or MariaDB
- A web browser
- Internet connection for external map tiles and JavaScript libraries loaded through CDNs

### Step 1: Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/sanyogadhikari40-create/Jalsathi.git
```

### Step 2: Move the Project

For XAMPP on Windows, place the project folder inside:

```text
C:\xampp\htdocs\
```

The project folder should be:

```text
C:\xampp\htdocs\jalsathi-ai
```

If your downloaded repository folder has a different name, rename it or adjust the URL accordingly.

### Step 3: Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4: Create the Database

Open:

```text
http://localhost/phpmyadmin
```

Create a database named:

```sql
CREATE DATABASE jalsathi_ai;
```

Select the database and execute the following SQL.

### Step 5: Create Database Tables

```sql
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    river VARCHAR(100) DEFAULT 'Koshi River',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE readings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_id INT NOT NULL,
    rainfall DECIMAL(6,2) NOT NULL,
    water_level DECIMAL(6,2) NOT NULL,
    risk_level VARCHAR(20) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES locations(id)
);

CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_id INT NOT NULL,
    risk_level VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES locations(id)
);
```

### Step 6: Configure Database Connection

Create your local `db.php` configuration using the connection settings expected by the project.

For a standard XAMPP installation, the local database settings are commonly:

- Host: `localhost`
- Username: `root`
- Password: Your local MySQL password, commonly empty on a default XAMPP installation
- Database: `jalsathi_ai`

**Important:** Never upload your actual database credentials to GitHub.

The repository may include `db.example.php` as a configuration template. Copy it to `db.php` and enter your local settings, if that template matches the project.

### Step 7: Add Demonstration Data

Insert the monitoring locations and readings into the database before opening the dashboard.

The prototype currently demonstrates four monitoring points:

- Chatara
- Prakashpur
- Koshi Barrage
- Barahakshetra Monitoring Point

The supplied coordinates and readings are demonstration values and should not be treated as verified official monitoring records.

### Step 8: Run the Project

Open your browser and visit:

```text
http://localhost/jalsathi-ai/
```

The JalSathi AI dashboard should now load.

---

## 📍 Demonstration Monitoring Locations

The prototype includes four selected monitoring points:

| Location | Illustrative Risk |
|---|---|
| Chatara | MODERATE |
| Prakashpur | HIGH |
| Koshi Barrage | CRITICAL |
| Barahakshetra Monitoring Point | LOW |

These are demonstration records, not confirmation of actual river conditions.

---

## 🧪 Demonstration

To demonstrate the system:

1. Open the JalSathi AI dashboard.
2. Show the flood-risk statistics.
3. Explore the interactive map.
4. Click a monitoring marker.
5. Explain the rainfall and water-level readings.
6. Show the rainfall and water-level charts.
7. Click **Simulate Water-Level Rise**.
8. Observe how risk classifications, charts and warnings change.
9. Click **Reset Simulation**.
10. Open the **Evacuation Info** panel and explain its current limitations.

---

## 🌍 Potential Applications

JalSathi AI demonstrates how a digital monitoring platform could support:

- Flood-risk awareness among riverside communities.
- Monitoring of selected riverbank locations.
- Understanding rainfall and water-level changes.
- Visual communication of warning information.
- Future integration with official flood-monitoring systems.

---

## 🚀 Future Scope

The project can be improved through the following developments:

1. **Live Sensor Integration:** Connect water-level sensors to collect actual readings.
2. **Weather API Integration:** Retrieve rainfall and weather information from reliable sources.
3. **AI-Based Prediction:** Develop and validate predictive models using historical and real-time datasets.
4. **Official Alert Integration:** Connect with authorised government warning systems.
5. **Verified Evacuation Information:** Integrate verified evacuation centres and routes from responsible authorities.
6. **SMS and Mobile Notifications:** Deliver alerts to registered community members.
7. **Nepali Language Support:** Make the system more accessible to local communities.
8. **Historical Data Analysis:** Track changes in water levels and rainfall over time.

---

## ⚠️ Limitations and Disclaimer

JalSathi AI is currently an educational and hackathon demonstration prototype.

- It uses simulated demonstration readings.
- Its risk thresholds are illustrative.
- It is not connected to live river sensors.
- It does not provide scientifically validated flood predictions.
- Map circles represent monitoring-point visualisations, not verified flood boundaries.
- Evacuation centres and routes have not been verified or integrated.
- It must not replace official emergency warnings or local-authority instructions.

Do not use this prototype as the sole basis for real-world evacuation or emergency decisions.

---

## 👥 Project Team

**Project Name:** JalSathi AI  
**Project Category:** Disaster Management / Flood Monitoring  
**Focus Area:** Selected locations along the Nepal-side banks of the Koshi River  
**Project Type:** Student Hackathon Prototype

---

## 📂 Source Code

GitHub Repository:

https://github.com/sanyogadhikari40-create/Jalsathi

---

## ❤️ Our Vision

We believe technology can help communities become better informed and prepared for natural disasters.

JalSathi AI is a step towards exploring how accessible digital tools, geographical visualisation and data-driven monitoring can contribute to flood awareness in Nepal.

**JalSathi AI — Smarter Monitoring, Safer Communities.**

---

*Developed as a student hackathon project.*

</p>
<p>
<b>AI technology used</b>: ChatGPT, Gemini, Claude, Copilot, Perplexity

</p>