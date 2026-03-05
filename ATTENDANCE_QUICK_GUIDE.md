# Quick Reference: Updated Attendance System

## For Staff Members 👥

### Check-in Times
| Time | Action | Status |
|------|--------|--------|
| 7:50 AM - 10:00 AM | **MANDATORY** - Tap "Morning Check-in" | Full day required |
| 10:01 AM - 1:59 PM | ❌ Can't check in anymore (come later at 2 PM) | Marked absent at 2 PM |
| 2:00 PM - 5:59 PM | **OK** - Tap "Afternoon Check-in" | Partial day (afternoon) |
| 6:00 PM onwards | ❌ Check-in closed for the day | Marked absent |

### Full Day Requirements (Morning Arrival)
1. ✅ **7:50-10:00 AM** → Tap "**Morning Check-in**" (auto-fires at OBX)
2. ✅ **11:50 AM-1:00 PM** → Tap "**Lunch Check-out**" (auto-fires when ready)
3. ✅ **1:00-1:20 PM** → Tap "**Lunch Check-in**" (auto-fires when returning)
4. ✅ **5:00-5:59 PM** → Tap "**PM Check-out**" (auto-fires to leave)

**Result:** Status = "Present" ✅

### Afternoon Arrival (2 PM+)
1. ✅ **2:00-5:59 PM** → Tap "**Afternoon Check-in**"
   - System automatically skips lunch (no lunch break expected)
   - Time display shows as "Afternoon Arrival" with orange indicator
2. ✅ **5:00-5:59 PM** → Tap "**PM Check-out**"

**Result:** Status = "Afternoon" (orange indicator ☀️)

### Partial Day (Half-Day)
**What triggers it:**
- Checked in in the morning ✓
- Went for lunch break (Lunch Out) ✓
- **Did NOT return from lunch** ✗
- Missed PM deadline (1:20 PM passed without Lunch In)

**Result:** Status = "Half-Day" 🕐

### Not Shown (Absent)
- **Did not check in by 10:00 AM**
- **And did not check in at 2:00 PM**

**Result:** Status = "Absent" ❌ 
**Auto-marked by system at 6:00 PM**

---

## For Managers/Admins 🎯

### Key Improvements
✅ **More flexible arrival** - Staff can arrive at 2 PM without full absence mark  
✅ **Smarter halfday detection** - Automatically identifies partial days  
✅ **Better history view** - Color-coded status indicators  
✅ **Better mobile support** - Responsive design works on all devices  

### New Status Types in History
| Status | Icon | Color | Meaning |
|--------|------|-------|---------|
| Present | ✓ | Green | Full day attendance |
| Afternoon | ☀️ | Orange | Arrived after 10 AM |
| Half-Day | 🕐 | Purple | Morning only, skipped afternoon |
| Absent | ✗ | Red | Did not show up at all |
| Holiday | 🎉 | Indigo | Approved holiday/leave |
| Suspended | 🚫 | Orange-brown | Account suspended |

### Auto-Sweep Details
**Daily Automatic Cleanup at 6:00 PM:**
- ✅ Identifies halfday: Morning check-in + lunch break but no return
- ✅ Marks absent: No check-in any time during day
- ✅ Handles afternoon arrivals correctly (not marked as absent)

### Viewing Attendance History
1. Go to **Attendance Tracking** page
2. Scroll to **Attendance History** section
3. Click week header to expand/collapse
4. View detailed times for each day:
   - Check-in time
   - Lunch out time
   - Lunch in time  
   - Check-out time
   - Duration (auto-calculated)
   - Status badge (color-coded)

### Desktop Layout (Fixed!)
✅ **4 Buttons in a row** - Clean alignment  
✅ **Proper detail section** - Times display correctly  
✅ **Responsive grid** - Auto-adjusts on different screen sizes  

### Mobile Layout
✅ **1 Button per row** - No overlap  
✅ **Readable text** - Smaller but clear fonts  
✅ **Touch-friendly** - Proper button spacing  

---

## Frequently Asked Questions

### Q: I arrived at 11 AM, can I check in?
**A:** For this system, you must check in either:
- Between 7:50-10:00 AM (morning), OR
- Between 2:00-5:59 PM (afternoon)

At 11 AM, you're in the "rest window" - please wait until 2:00 PM to check in as an afternoon arrival, or arrive before 10:00 AM tomorrow.

### Q: I left for lunch but forgot to mark Lunch In. What happens?
**A:** The system will automatically mark you as "Half-Day" at 6:00 PM because:
- ✓ You checked in (morning)
- ✓ You went to lunch (lunch out)
- ✗ You didn't come back (no lunch in by 1:20 PM)

### Q: If I arrive at 3 PM, do I need to lunch?
**A:** No! If you arrive at 3 PM (afternoon arrival):
- No lunch break expected
- Just check in at 3 PM
- Work until 5:00-5:59 PM and check out
- You'll be marked "Afternoon" (not absent)

### Q: Can I manually edit my status?
**A:** Typically no - the system is automatic. Contact your manager if:
- You have an excused absence
- You need to mark a holiday
- There's an error in your record

---

## System Status Indicators

### Green (Present)
- ✅ All attendance requirements met
- Full 8-hour day logged

### Orange/Yellow (Afternoon)
- ⏰ Arrived after 10 AM
- Still acceptable (just partial day)

### Purple (Half-Day)
- ⚠️ Morning only
- Didn't return from lunch

### Red (Absent)
- ❌ Did not show up
- No activity logged

### Indigo (Holiday)
- 🎉 Approved day off

---

## Tips for Success ✨

1. **Arrive by 10 AM** → Get full day recorded more easily
2. **Complete lunch cycle** → Morning check in → Lunch out → Lunch in → Evening checkout
3. **Check your status** → Review the status indicator at top of Attendance page
4. **Review history** → Check Attendance History weekly to ensure all days accurate
5. **Contact admin** → If status is incorrect, notify manager immediately

---

**System Auto-Updates Every Hour** ⏰  
**Comprehensive Audit at 6:00 PM Daily** 🔍  
**Data Saved to Server** ☁️

For technical support, contact: IT Department
For attendance disputes, contact: HR Manager
