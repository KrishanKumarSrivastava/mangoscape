# Hotel Timeslot Manager

A comprehensive WordPress plugin for managing hotel guest check-in and check-out time slots. Designed specifically for caretakers and administrators to easily add, edit, and manage guest timeslots when they arrive at the property.

## Features

### ✨ Core Features
- **Easy Timeslot Management**: Add, edit, and delete guest check-in/check-out time slots
- **Guest Information**: Store guest names, emails, and phone numbers
- **Status Tracking**: Track timeslot status (Pending, Confirmed, Completed, Cancelled)
- **Notes Support**: Add special instructions or notes for each timeslot
- **Audit Trail**: Automatic logging of all changes for compliance and record-keeping

### 📊 Admin Dashboard
- Intuitive admin interface at **Hotel Timeslots** menu
- Real-time timeslot listing with filtering capabilities
- Filter by property ID and status
- Quick edit and delete actions
- Date and time picking with HTML5 inputs

### 🎨 Frontend Display
- Beautiful responsive shortcode `[hotel_timeslots property_id="123"]`
- Card-based layout with status indicators
- Color-coded status badges
- Mobile-friendly design
- Guest contact information display

### 🔌 REST API
Full REST API support for programmatic access:

```
GET    /wp-json/htm/v1/timeslots                 - List all timeslots
POST   /wp-json/htm/v1/timeslots                 - Create new timeslot
GET    /wp-json/htm/v1/timeslots/{id}            - Get single timeslot
POST   /wp-json/htm/v1/timeslots/{id}            - Update timeslot
DELETE /wp-json/htm/v1/timeslots/{id}            - Delete timeslot
GET    /wp-json/htm/v1/timeslots/{id}/history    - Get change history
```

## Installation

1. **Upload the plugin**
   - Download or clone this repository
   - Upload the `hotel-timeslot-manager` folder to `/wp-content/plugins/`

2. **Activate the plugin**
   - Go to WordPress admin dashboard
   - Navigate to **Plugins**
   - Click **Activate** for "Hotel Timeslot Manager"

3. **Database Setup**
   - Tables are automatically created on activation
   - No manual database setup required

## Usage

### Admin Interface

1. Navigate to **Hotel Timeslots** in the WordPress admin menu
2. Fill in the form with guest details:
   - **Property ID**: Your property identifier
   - **Guest Name**: Full name of the guest
   - **Guest Email**: Email address (optional)
   - **Guest Phone**: Phone number (optional)
   - **Check-in Date & Time**: When guest arrives
   - **Check-out Date & Time**: When guest leaves
   - **Status**: Set the timeslot status
   - **Notes**: Add any special instructions

3. Click **Save Timeslot** to create or update
4. Use the filters to find specific timeslots
5. Use Edit or Delete buttons to manage existing timeslots

### Frontend Display

Add the shortcode to any page or post:

```
[hotel_timeslots property_id="123"]
```

**Optional parameters:**
```
[hotel_timeslots property_id="123" status="confirmed" limit="50"]
```

### REST API Usage

**Create a new timeslot:**
```bash
curl -X POST http://yoursite.com/wp-json/htm/v1/timeslots \
  -H "Content-Type: application/json" \
  -d '{
    "property_id": 123,
    "guest_name": "John Doe",
    "guest_email": "john@example.com",
    "guest_phone": "+1234567890",
    "check_in_date": "2024-05-15",
    "check_in_time": "14:00",
    "check_out_date": "2024-05-17",
    "check_out_time": "11:00",
    "status": "confirmed",
    "notes": "VIP guest"
  }'
```

**Get all timeslots for a property:**
```bash
curl http://yoursite.com/wp-json/htm/v1/timeslots?property_id=123
```

## Database Schema

### wp_htm_timeslots Table
| Column | Type | Description |
|--------|------|-------------|
| id | BIGINT | Primary key |
| property_id | BIGINT | Property identifier |
| guest_name | VARCHAR(255) | Guest full name |
| guest_email | VARCHAR(255) | Guest email |
| guest_phone | VARCHAR(20) | Guest phone |
| check_in_date | DATE | Check-in date |
| check_in_time | TIME | Check-in time |
| check_out_date | DATE | Check-out date |
| check_out_time | TIME | Check-out time |
| status | VARCHAR(50) | Status (pending/confirmed/completed/cancelled) |
| notes | LONGTEXT | Additional notes |
| created_by | BIGINT | User ID of creator |
| updated_by | BIGINT | User ID of updater |
| created_at | DATETIME | Creation timestamp |
| updated_at | DATETIME | Last update timestamp |

### wp_htm_timeslot_history Table
| Column | Type | Description |
|--------|------|-------------|
| id | BIGINT | Primary key |
| timeslot_id | BIGINT | Reference to timeslot |
| action | VARCHAR(50) | Action type (create/update/delete) |
| old_values | LONGTEXT | Previous values (JSON) |
| new_values | LONGTEXT | New values (JSON) |
| changed_by | BIGINT | User ID of changer |
| changed_at | DATETIME | Timestamp of change |

## File Structure

```
hotel-timeslot-manager/
├── hotel-timeslot-manager.php           # Main plugin file
├── includes/
│   ├── class-database.php               # Database operations
│   ├── class-admin.php                  # Admin interface & AJAX handlers
│   ├── class-frontend.php               # Frontend display
│   └── class-api.php                    # REST API endpoints
├── assets/
│   ├── css/
│   │   ├── admin.css                    # Admin styling
│   │   └── frontend.css                 # Frontend styling
│   └── js/
│       ├── admin.js                     # Admin functionality
│       └── frontend.js                  # Frontend interactions
└── README.md                            # This file
```

## Requirements

- WordPress 5.0+
- PHP 7.2+
- MySQL 5.6+

## Permissions

The plugin requires **manage_options** capability (Administrator role) to:
- Access the admin interface
- Create, edit, or delete timeslots
- Access the REST API

## Translation Ready

The plugin is translation-ready with the text domain `hotel-timeslot-manager`. Language files can be added to the `/languages` folder.

## Support

For issues, questions, or feature requests, please visit the plugin repository.

## License

This plugin is licensed under the GPL v2 or later license.

## Changelog

### Version 1.0.0
- Initial release
- Core timeslot management functionality
- Admin interface with AJAX
- Frontend shortcode support
- REST API endpoints
- Audit trail logging
- Responsive design

## Contributing

Contributions are welcome! Feel free to submit issues and pull requests.

---

**Created for:** Mangoscape Hotel Management
**Author:** Mangoscape Development Team
