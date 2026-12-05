<?php

return [
    'MLM' => [
        [
            ['Member aur sale setup', 'Set up members and sales'],
            [
                ['Members kholkar seller ka naam aur contact save karein. Agar seller ko kisi existing member ne invite kiya tha, sponsor select karein. Sponsor Network mein us sponsor ke direct referrals check karein. Binary Placement ke Left aur Right slots team position ke liye hain. Order commission ke liye sponsor relationship use hota hai.', 'Open Members and save the seller’s name and contact details. If an existing member invited the seller, select that member as sponsor. Check the sponsor’s direct referrals in Sponsor Network. The Left and Right slots in Binary Placement describe team position. Commission follows the sponsor relationship.'],
                ['Products mein item ka naam aur price save karein. Orders par Record Sale kholein, seller aur product select karein, quantity set karein aur Save Order dabayein. System order number deta hai aur record Pending dikhta hai. Example mein ₹500 ka product aur quantity 3 se order total ₹1,500 hoga.', 'Save the item name and price in Products. In Orders, open Record Sale, choose the seller and product, enter the quantity and select Save Order. The system assigns an order number and the record starts as Pending. A ₹500 product with a quantity of 3 gives a total of ₹1,500.'],
                ['Order Pending hai to Update Order se seller, product ya quantity correct karein. Wahi product rakhen to original unit price use hota hai. Naya product select karne par uske current price se total calculate hota hai. Sale abandon ho gayi to Cancel Order karein. Sale complete hai to Confirm karein.', 'While the order is Pending, use Update Order to correct the seller, product or quantity. Keeping the same product preserves its original unit price. Choosing a different product uses that product’s current price. Cancel an abandoned sale. Confirm once the sale is complete.'],
            ],
        ],
        [
            ['Commission aur payout reconcile karein', 'Reconcile commission and payouts'],
            [
                ['Commission report mein order number search karein. Seller ki earning aur applicable sponsor-level entries dekhein. Company Settings mein configured rates aur order value calculation ke inputs hain. Example mein ₹1,500 ke confirmed order par 10% seller rate ka seller commission ₹150 hai. Sponsor rates alag se apply hote hain.', 'Search for the order number in Commission. Review the seller’s earning and any applicable sponsor-level entries. The configured rates and the order value are inputs to the calculation. For example, a confirmed ₹1,500 order at a 10% seller rate produces ₹150 in seller commission. Sponsor rates apply separately.'],
                ['Confirmed order wapas aaya to Orders mein Record Return use karein. Commission report mein reversal check karein. Payouts section mein earning aur payment ke beech ka difference clear hota hai. Payout request review karein, approve karein aur actual payment ke baad reference save karke Mark Paid karein.', 'If a confirmed order is returned, use Record Return and check the reversal in Commission. Payouts tracks payment of earnings. Review and approve the request, then save the payment reference and mark it paid after sending the actual payment.'],
                ['Agar expected commission missing hai, pehle order status check karein, phir recorded seller aur sponsor relationship verify karein. Agar amount mismatch hai, order total aur applicable rate dekhkar calculate karein. Activity Report mein account aur date se related change dhoondh sakte hain.', 'If an expected commission is missing, check the order status first, then verify the seller and sponsor relationship. If the amount differs, check the order total and the applicable rate. Use Activity Report to find relevant changes by account or date.'],
            ],
        ],
        [
            ['200 orders mein se 50 ka report', 'Report on 50 out of 200 orders'],
            [
                ['Orders list par pehle date ya status filter lagayein. Agar aapko confirmed December sales chahiye, Confirmed status aur month ka From aur To set karein. Search se seller, product ya order number ke matching results bhi dhoondh sakte hain.', 'On the Orders list, start with a date or status filter. For confirmed December sales, select Confirmed and enter the month’s From and To dates. Search can also find matching sellers, products or order numbers.'],
                ['Download CSV ya Download PDF kholein. Choose specific orders select karein aur 50 records tick karein. Select all shown orders sirf picker mein dikh rahe records tick karta hai. All matching orders current filters ke sab matching orders export karta hai. Order number aur Date ko tick rakhein agar baad mein list se entries match karni hain.', 'Open Download CSV or Download PDF, choose specific orders and tick the 50 records. Select all shown orders ticks the records displayed in the picker. All matching orders exports every order matching the filters. Keep Order number and Date selected if you need to match exported entries back to the list.'],
                ['CSV spreadsheet mein sorting aur totals ke kaam aata hai. PDF sharing ya printing ke liye use karein. PDF mein logo ke liye Yes select karke apni image upload karein. Preview mein confirm karein ki file sahi hai. Wahi image header aur faint watermark mein aayegi. Text watermark optional hai.', 'Use CSV for spreadsheet sorting and totals. Use PDF for sharing or printing. Select Yes to upload a logo for the PDF. Check the preview before downloading. The same image appears in the header and as a faint watermark. A text watermark is optional.'],
            ],
        ],
    ],
    'CRM' => [
        [
            ['Pehli enquiry se follow-up tak', 'From initial enquiry to follow-up'],
            [
                ['Leads and follow-ups mein customer ya company ka naam save karein. Contact number aur email ko verify karke enter karein. Source ka matlab enquiry kahan se aayi, jaise referral ya website. Interested Product mein relevant offering chunne se team ko baat ka context milta hai.', 'In Leads and follow-ups, save the customer or company name. Verify the contact number and email before entering them. Source means where the enquiry came from, such as a referral or the website. Select the offering under Interested Product to give the team context.'],
                ['Example mein ek business website redesign puchta hai. Source Website aur relevant product save karein. Discussion ki short note likhein aur next follow-up ke liye agreed date rakhein. Follow-up par customer se kya clear karna hai, jaise pages aur launch timeline, note mein likh dein.', 'Suppose a business asks about a website redesign. Save Website as the source and select the relevant product. Record a short note about the conversation and set the next date you agreed on. Note what you need to clarify next, such as the pages and target launch date.'],
                ['Customer se baat karne ke baad existing lead open karein. Abhi ki stage aur next follow-up date update karein. Example mein proposal bheja hai aur feedback do din baad milega, to note mein proposal bhejne ki baat aur next call date save karein.', 'After speaking with the customer, open the existing lead. Update its present stage and next follow-up date. For example, if you sent a proposal and expect feedback in two days, record the proposal and schedule the next call.'],
            ],
        ],
        [
            ['Dashboard se daily work decide karein', 'Use the dashboard to plan daily work'],
            [
                ['CRM dashboard kholkar upcoming follow-ups aur stage counts dekhein. Jis lead par action due hai, uski details padhein aur last note se conversation continue karein. Status pipeline mein position batata hai. Follow-up date batati hai ki dobara contact kab karna hai.', 'Open the CRM dashboard and check upcoming follow-ups and stage counts. Read the details of a lead that needs action and continue from the last note. Status describes the lead’s position in the pipeline. The follow-up date describes when to contact them again.'],
                ['Agar search mein expected enquiry nahi milti, name, email ya phone se try karein aur status filters clear karein. Duplicate banane se pehle check karein ki existing lead ki contact details aur company match karti hain. Zarurat ho to existing record mein latest conversation add karein.', 'If an expected enquiry is missing, try searching by name, email or phone and clear status filters. Before creating a duplicate, check whether an existing lead has matching contact and company details. Update the existing record with the latest conversation when appropriate.'],
                ['Lead Status breakdown se dekhein kitni enquiries har stage par hain. Stage counts badle hain to underlying records verify karein. CRM mein conversation aur stage record hoti hai. Project instalments track karne ke liye client ka record Master mein maintain karein.', 'Use the Lead Status breakdown to see how many enquiries are in each stage. If counts change, check the underlying records. CRM tracks the conversation and stage. Maintain the client record in Master when you need to track project instalments.'],
            ],
        ],
    ],
    'Master' => [
        [
            ['Client aur instalment plan', 'Set up a client and instalment plan'],
            [
                ['Clients mein contact, website aur project services add karein. Agar ek hi client ke liye Web aur Hosting dono hain to dono applicable services select karein. Example mein ₹60,000 project par 50% ₹30,000, 30% ₹18,000 aur 20% ₹12,000 banta hai.', 'Add the contact, website and project services in Clients. Select both Web and Hosting if they apply to the same client. For a ₹60,000 project, 50% is ₹30,000, 30% is ₹18,000 and 20% is ₹12,000.'],
                ['Har instalment ki agreed Due Date set karein. Paisa milne par related Received On field mein actual date daalein. Next Review mein client discussion ki date aur Review Notes mein agenda likhein. Hosting Notes mein service ya renewal ka context rakhein.', 'Set the agreed Due Date for each instalment. When payment arrives, enter the actual date in its Received On field. Record the client discussion date under Next Review and the agenda in Review Notes. Keep service or renewal context in Hosting Notes.'],
                ['Client Radar par Overdue, Next 30 days aur Needs a date dekhein. Missing date wale client ka naam kholkar outstanding instalments ya review ki details padhein. Client form mein actual date save karne ke baad radar par updated position check karein.', 'Review Overdue, Next 30 days and Needs a date in Client Radar. Open a client with missing dates to see its outstanding instalments or reviews. Save the actual date in the client form and check the updated position in the radar.'],
            ],
        ],
    ],
    'Visit' => [[
        ['Field visit ka example', 'Example field visit'],
        [
            ['Locations mein customer site ka naam, address aur available map coordinates save karein. Location type aur category use karte waqt team ke agreed names rakhein.', 'Save the customer site name, address and available map coordinates in Locations. Use the location type and category names your team has agreed on.'],
            ['Visits mein customer, location aur visit date enter karein. Meeting ke baad Outcome mein decision aur koi pending task likhein, jaise site measurements client se lene hain.', 'Enter the customer, location and visit date in Visits. After the meeting, record its decision and any outstanding task, such as obtaining site measurements.'],
            ['Agar route document karna hai, Map Routes mein start, end aur distance save karein. Vehicle record mein registration aur assigned driver check karein.', 'If you need route records, save the start, end and distance in Map Routes. Check the vehicle registration and assigned driver in Vehicles.'],
        ],
    ]],
    'Inventory' => [[
        ['Stock aur dispatch ka example', 'Example stock and dispatch'],
        [
            ['Item Units mein Box aur Godowns mein Main Warehouse record karein. Items mein unique SKU, unit aur category save karein. Ek item ke do sizes hain to variants alag code se identify karein.', 'Record Box in Item Units and Main Warehouse in Godowns. Save a unique SKU, unit and category in Items. Use separate variant codes when an item comes in two sizes.'],
            ['Item Stock mein verify karein ki quantity sahi warehouse aur unit se judi hai. Example mein 24 boxes receive hue aur 6 dispatch hue, to expected remaining quantity 18 boxes hai.', 'Check that the quantity in Item Stock is associated with the right warehouse and unit. If you received 24 boxes and dispatched 6, the expected balance is 18 boxes.'],
            ['Challan mein dispatch date, source, destination aur quantity rakhein. Inventory Log mein movement record check karein. Stock summary mein physical count aur existing record ko compare karein.', 'Keep dispatch date, source, destination and quantity on the challan. Check the movement entry in Inventory Log and compare the physical count with the stock summary.'],
        ],
    ]],
    'HRMS' => [[
        ['Employee attendance aur leave', 'Employee attendance and leave'],
        [
            ['Employees mein employee code, email, department aur joining date save karein. Same name wale employees ko code se identify karein.', 'Save employee code, email, department and joining date. Use the code to distinguish employees with the same name.'],
            ['Attendance mein employee aur date ke saath check-in aur check-out enter karein. Daily Attendance Summaries mein us din ke present aur absent count record karein.', 'Enter the employee, date, check-in and check-out in Attendance. Record that day’s present and absent counts in Daily Attendance Summaries.'],
            ['Leave Types mein approved leave categories aur allowance record karein. Leave Requests mein employee, from date, to date aur reason verify karein.', 'Record the approved leave categories and allowances in Leave Types. Verify employee, dates and reason in Leave Requests.'],
        ],
    ]],
    'Website' => [[
        ['Banner update ka example', 'Example banner update'],
        [
            ['Banners mein campaign ka naam, image URL aur click destination link enter karein. Display order mein expected position set karein.', 'Enter the campaign name, image URL and click destination in Banners. Set the expected position with Display Order.'],
            ['Supported record par website publishing option set karein agar connected website ko item dikhana hai. Website kholkar image, link aur order check karein.', 'Enable publishing on a supported record when the connected website should display it. Open the website and check the image, link and position.'],
            ['Page categories mein slug ko predictable rakhein. Page Metadata mein relevant page path aur readable description add karein.', 'Keep category slugs predictable. In Page Metadata, add the relevant page path and a readable description.'],
        ],
    ]],
    'LMS' => [[
        ['Course se receipt tak', 'From course to receipt'],
        [
            ['Course Category aur Course banayein. Course code aur fee record karein. Batch mein start aur end date rakhein, Subjects aur Topics mein curriculum ka breakdown store karein.', 'Create a course category and course. Record the course code and fee. Add start and end dates in Batches and record the curriculum in Subjects and Topics.'],
            ['Students mein contact aur student code save karein. Student Courses mein student ko course aur enrolment date ke saath record karein.', 'Save the contact and student code in Students. In Student Courses, record the student, course and enrolment date.'],
            ['Fee Calendar mein expected date aur amount rakhein. Payment aane par Fee Collection mein actual date aur amount record karein, phir Receipts mein payment ka receipt reference rakhein.', 'Record the expected date and amount in the Fee Calendar. When payment arrives, record the actual date and amount in Fee Collection and keep its receipt reference in Receipts.'],
        ],
    ]],
    'ECom' => [[
        ['Catalog se order tak', 'From catalog to order'],
        [
            ['Product Category mein group aur slug banayein. Products mein active product ka naam aur price save karein. Feature fixed specification hoti hai, option customer ki selectable choice hoti hai.', 'Create a group and slug in Product Categories. Save the active product name and price in Products. A feature is a fixed specification. An option is a customer choice.'],
            ['Example mein laptop bag ka material ek feature hai aur black ya blue ek option ho sakta hai. Dono ko relevant product ke naam se record karein.', 'For a laptop bag, material is a feature and black or blue can be options. Record both against the relevant product name.'],
            ['Sale aayi to Orders mein seller, product aur quantity verify karke record karein. Order status aur total Orders list se check karein.', 'When a sale arrives, verify the seller, product and quantity before recording it in Orders. Check the order status and total in the list.'],
        ],
    ]],
    'Setup' => [[
        ['Company settings aur demo access', 'Company settings and demo access'],
        [
            ['My Company mein display name, logo aur brand colour set karein. Branches mein separate office ka code, email aur address record karein.', 'Set the display name, logo and brand colour in My Company. Record each office’s code, email and address in Branches.'],
            ['Client ko example screens dikhane ke liye Roles mein required modules ka role banayein. Demo Access mein client login ko wahi role ya selected modules grant karein.', 'To show sample screens to a client, create a role with the necessary modules. In Demo Access, assign that role or the selected modules to the client login.'],
            ['Status Settings mein label aur colour update karein. Naya form kholkar dekhein ki Available in forms ke hisaab se option aata hai aur set kiya hua default preselected hai.', 'Update labels and colours in Status Settings. Open a new form to check that availability controls the options and the chosen default is preselected.'],
        ],
    ]],
    'Owner' => [[
        ['Company access manage karein', 'Manage company access'],
        [
            ['Companies se organisation register karein. Admin email ko verify karein, kyunki isi account se company workspace manage hoga.', 'Register the organisation in Companies. Verify the administrator email because that account manages the company workspace.'],
            ['Access management mein company aur account identify karein. Jis admin ya user ka access band karna hai, usi record par revoke action use karein.', 'Identify the company and account in access management. Revoke the intended administrator or user account.'],
            ['Access dobara dene se pehle company aur account details check karein. Restore ke baad user se expected workspace kholkar confirm karwayein.', 'Before restoring access, check the company and account details. Ask the user to confirm they can open the expected workspace after restoration.'],
        ],
    ]],
    'Member' => [[
        ['Apni earnings aur payout', 'Your earnings and payout'],
        [
            ['My Sales mein order status aur order number dekhein. My Earnings mein confirmed sale ki commission entry order ke hisaab se match karein.', 'Check order status and number in My Sales. Match the commission entry for a confirmed sale by order in My Earnings.'],
            ['My Team mein direct referrals check karein. Agar sponsor ya team record expected se alag hai, company admin ko relevant member ka naam dein.', 'Check your direct referrals in My Team. If a sponsor or team record differs from what you expect, give your company administrator the relevant member name.'],
            ['My Payouts mein available balance dekhein aur uske andar ki amount request karein. Request approve ya paid hone par status aur available payment reference check karein.', 'Check your available balance in My Payouts and request an amount within it. When the request is approved or paid, check its status and any available payment reference.'],
        ],
    ]],
];
