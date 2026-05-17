# Export Reports System - User Guide

## Overview
The Export Reports system provides administrators with the ability to generate, preview, and download various reports in multiple formats (CSV, Excel, PDF).

## Features

### 1. **Report Types Available**

#### User Report
- Lists all users across all categories (Residents, Seniors, PWDs)
- Includes: ID, Name, Email, User Type, Status, Registration Date
- Shows total users, active users, and inactive user count

#### Appointment Report
- Shows all vaccination appointments
- Includes: Appointment ID, User Name, Vaccine Type, Appointment Date, Status
- Displays total appointments, completed, and pending appointments

#### Health Records Report
- Displays all health records in the system
- Includes: Record ID, User Name, Record Type, Blood Type, Allergies
- Shows total health records count

#### Comprehensive Report
- Summary statistics of the entire system
- Includes: Total users, active users, appointments, health records, etc.

### 2. **Export Formats**

#### CSV (Comma-Separated Values)
- Compatible with Excel, Google Sheets, and most spreadsheet applications
- UTF-8 encoded with BOM for proper character encoding
- File format: `ReportName_YYYY-MM-DD.csv`

#### Excel
- Microsoft Excel compatible format (.xlsx)
- Tab-separated values with proper formatting
- File format: `ReportName_YYYY-MM-DD.xlsx`

#### PDF
- Print-friendly HTML format that can be saved as PDF
- Professional table formatting with colors and styling
- File format: `ReportName_YYYY-MM-DD.pdf`

### 3. **Quick Export Buttons**

Located on the main Reports page, these buttons allow quick export of standard reports:

- **User Report**: Export/Preview user information
- **Appointment Report**: Export/Preview vaccination appointments
- **Health Records Report**: Export/Preview health records

Each report type has two buttons:
- **Preview**: Opens the report in a new window to view data before export
- **Export**: Directly downloads the report in the selected format

### 4. **Custom Report Generation**

The Custom Report section allows you to:

1. **Select Report Type**: Choose from Users, Appointments, Health Records, or Comprehensive reports
2. **Select Date Range** (Optional):
   - From Date: Starting date for filtering
   - To Date: Ending date for filtering
3. **Select Export Format**: CSV, Excel, or PDF
4. **Generate Report**:
   - Click "Preview Report" to see data before exporting
   - Click "Generate & Download" to download the report immediately

### 5. **Report Preview Feature**

Before exporting, you can preview the report data:

- **Data Preview Table**: See the first 50 records
- **Record Count**: Shows total records available
- **Column Count**: Number of data columns
- **Generation Date**: Current date of report generation
- **Export Buttons**: Quick access to download in any format

### 6. **File Locations**

All exported reports are downloaded to your computer's Downloads folder with the format:
```
[ReportName]_YYYY-MM-DD.[format]
```

Examples:
- `User_Report_2024-05-16.csv`
- `Vaccination_Appointments_Report_2024-05-16.xlsx`
- `Health_Records_Report_2024-05-16.pdf`

## System Files

### Backend Files
- **export_reports.php** (`/backend/export_reports.php`)
  - Handles all report export logic
  - Manages CSV, Excel, and PDF generation
  - Processes date filtering and data compilation

- **report_preview.php** (`/admin/report_preview.php`)
  - Displays report preview with sample data
  - Shows record count and statistics
  - Provides quick export options

### Frontend Files
- **reports.php** (`/admin/reports.php`)
  - Main reports interface
  - Contains all report generation controls
  - User-friendly dashboard layout

## How to Use - Step by Step

### Quick Export
1. Navigate to Admin Dashboard → Reports → Generate Reports
2. Choose report type or use quick export buttons
3. Select export format (CSV, Excel, or PDF)
4. Click "Export" button
5. File will download automatically

### Custom Report with Filtering
1. Scroll to "Report Generation Options" section
2. Select "Report Type" from dropdown
3. (Optional) Set "From Date" and "To Date"
4. Select "Format" (CSV, Excel, or PDF)
5. Click "Preview Report" to review data
6. Click "Generate & Download" to export

### Preview Before Export
1. Click "Preview" button for any report type
2. New window opens showing sample data
3. Review data accuracy and record count
4. Click appropriate export button to download
5. Close preview window when done

## Database Integration

Reports pull data from the following database tables:
- `residents` - Resident user information
- `seniors` - Senior user information
- `pwds` - PWD user information
- `vaccine_appointments` - Appointment records
- `health_records` - Health record data

## Features Summary

| Feature | Description |
|---------|-------------|
| Multiple Report Types | Users, Appointments, Health Records, Comprehensive |
| Date Filtering | Optional date range for custom reports |
| Multiple Export Formats | CSV, Excel, PDF support |
| Preview Functionality | View data before exporting |
| Automatic Timestamping | Reports automatically dated |
| UTF-8 Support | Proper character encoding for all formats |
| Responsive Design | Works on desktop and tablet devices |

## Troubleshooting

### Report not loading
- Ensure you have admin session active
- Check database connection in `/config/db_connection.php`

### Export not working
- Verify file permissions in backend directory
- Check browser popup blocker settings (for preview)
- Ensure adequate disk space for downloads

### Special characters not displaying correctly
- Ensure your spreadsheet application is set to UTF-8 encoding
- When opening CSV in Excel, use Text Import Wizard

### Empty reports
- Check date filters if using custom reports
- Verify data exists in database for selected date range
- Try without date filters to see all available data

## Security Notes

- Reports are only accessible to authenticated admin users
- Session validation required for all export operations
- Data is processed server-side before export
- No data is logged or stored after export completion

## Future Enhancements

Potential improvements for the export system:
- Advanced filtering options
- Graph and chart inclusion in PDF exports
- Scheduled automatic report generation
- Email delivery of reports
- Report templates customization
- Real-time data export updates
