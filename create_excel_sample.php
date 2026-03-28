<?php
// Create a proper Excel XLSX file for testing
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="sample_students.xlsx"');
header('Cache-Control: max-age=0');

// Sample student data
$students = [
    ['Full Name', 'Roll Number', 'Email'],
    ['Rahul Kumar', '101', 'rahul.kumar@email.com'],
    ['Priya Sharma', '102', 'priya.sharma@email.com'],
    ['Amit Singh', '103', 'amit.singh@email.com'],
    ['Neha Patel', '104', 'neha.patel@email.com'],
    ['Vikram Reddy', '105', 'vikram.reddy@email.com'],
    ['Anjali Gupta', '106', 'anjali.gupta@email.com'],
    ['Rohit Verma', '107', 'rohit.verma@email.com'],
    ['Kavita Joshi', '108', 'kavita.joshi@email.com'],
    ['Suresh Kumar', '109', 'suresh.kumar@email.com'],
    ['Meera Nair', '110', 'meera.nair@email.com'],
    ['Arjun Singh', '111', 'arjun.singh@email.com'],
    ['Divya Mishra', '112', 'divya.mishra@email.com'],
    ['Karan Thakur', '113', 'karan.thakur@email.com'],
    ['Pooja Rao', '114', 'pooja.rao@email.com'],
    ['Deepak Choudhary', '115', 'deepak.choudhary@email.com'],
    ['Swati Deshmukh', '116', 'swati.deshmukh@email.com'],
    ['Manoj Tiwari', '117', 'manoj.tiwari@email.com'],
    ['Rekha Menon', '118', 'rekha.menon@email.com'],
    ['Sanjay Gupta', '119', 'sanjay.gupta@email.com'],
    ['Anita Singh', '120', 'anita.singh@email.com'],
    ['Mohan Lal', '121', 'mohan.lal@email.com'],
    ['Sonia Kumar', '122', 'sonia.kumar@email.com'],
    ['Rajesh Sharma', '123', 'rajesh.sharma@email.com'],
    ['Komal Yadav', '124', 'komal.yadav@email.com'],
    ['Pankaj Joshi', '125', 'pankaj.joshi@email.com'],
    ['Geeta Devi', '126', 'geeta.devi@email.com'],
    ['Ramesh Kumar', '127', 'ramesh.kumar@email.com'],
    ['Lata Singh', '128', 'lata.singh@email.com'],
    ['Vijay Kumar', '129', 'vijay.kumar@email.com'],
    ['Suman Chatterjee', '130', 'suman.chatterjee@email.com'],
    ['Anil Sharma', '131', 'anil.sharma@email.com'],
    ['Preeti Gupta', '132', 'preeti.gupta@email.com'],
    ['Ravi Kumar', '133', 'ravi.kumar@email.com'],
    ['Neelam Patel', '134', 'neelam.patel@email.com'],
    ['Kavita Singh', '135', 'kavita.singh@email.com'],
    ['Alok Kumar', '136', 'alok.kumar@email.com'],
    ['Shweta Tiwari', '137', 'shweta.tiwari@email.com'],
    ['Mukesh Sharma', '138', 'mukesh.sharma@email.com'],
    ['Radhika Sharma', '139', 'radhika.sharma@email.com'],
    ['Nitin Kumar', '140', 'nitin.kumar@email.com'],
    ['Pooja Singh', '141', 'pooja.singh@email.com'],
    ['Amit Kumar', '142', 'amit.kumar@email.com'],
    ['Ritu Sharma', '143', 'ritu.sharma@email.com'],
    ['Vikas Gupta', '144', 'vikas.gupta@email.com'],
    ['Neha Singh', '145', 'neha.singh@email.com'],
    ['Rohit Kumar', '146', 'rohit.kumar@email.com'],
    ['Priya Sharma', '147', 'priya.sharma@email.com'],
    ['Alok Singh', '148', 'alok.singh@email.com'],
    ['Kavita Patel', '149', 'kavita.patel@email.com'],
    ['Rahul Sharma', '150', 'rahul.sharma@email.com']
];

// Create XLSX XML structure
$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
$xml .= '<Workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
$xml .= '  <Worksheet ss:Name="Students">' . "\n";
$xml .= '    <Table>' . "\n";

foreach ($students as $rowIndex => $row) {
    $xml .= '      <Row>' . "\n";
    foreach ($row as $cellIndex => $cellValue) {
        $xml .= '        <Cell>';
        if ($rowIndex === 0) {
            // Header row - bold
            $xml .= '<Data ss:Type="String"><B>' . htmlspecialchars($cellValue) . '</B></Data>';
        } else {
            // Data rows
            $xml .= '<Data ss:Type="String">' . htmlspecialchars($cellValue) . '</Data>';
        }
        $xml .= '</Cell>' . "\n";
    }
    $xml .= '      </Row>' . "\n";
}

$xml .= '    </Table>' . "\n";
$xml .= '  </Worksheet>' . "\n";
$xml .= '</Workbook>';

echo $xml;
?>
