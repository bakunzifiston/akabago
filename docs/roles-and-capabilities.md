# Roles in AkabaGO: capabilities, responsibilities and relationships

Written from the code (policies, routes and the portal menu), not from intentions. Each role section says what it **can** and **cannot** do; after them come the **responsibilities** of each role, the **relationships** between roles and
records, and where it is all enforced. The 19 fictional demo accounts that show every role are listed in `docs/demo-environment.md` (passwords are in the git-ignored
`docs/demo-accounts.md`).

Two kinds of role exist:

- **Platform roles** apply across all schools: super administrator, platform administrator, content administrator.
- **School and family roles** apply inside one school or one child: school administrator, teacher, parent or guardian (primary), additional caregiver.
  One person can hold several (the demo account `multi` is a teacher and a parent).

## At a glance

| Can they… | Super admin | Platform admin | Content admin | School admin | Teacher | Parent / guardian | Caregiver |
|---|---|---|---|---|---|---|---|
| See every school and its counts | yes | yes | no | own school only | no | no | no |
| Create a school | yes | yes | no | no | no | no | no |
| Manage user accounts (suspend, restore) | yes, including platform staff | yes, but not platform staff | no | no | no | no | no |
| Read the audit log | yes | yes | no | no | no | no | no |
| Reports (counts only) | all schools | all schools | no | own school | no | no | no |
| Read the content and activity library | yes | yes (read only) | yes | no | no | no | no |
| Write, review, publish content and activities | yes | no | yes | no | no | no | no |
| Prepare curriculum frameworks | yes | yes | yes | no | no | no | no |
| Make a framework live or retire it | yes | no | yes | no | no | no | no |
| Manage languages | yes | yes | yes | no | no | no | no |
| Browse the live curriculum | yes | yes | yes | yes | yes | yes | yes |
| Set up years, classes, staff | yes (any school entered) | yes (any school entered) | no | own school | no | no | no |
| Open a class roster | any class | any class | no | all classes | own classes only | no | no |
| Invite a parent to a class | yes | yes | no | yes | own classes only | no | no |
| See a child's profile | no | no | no | enrolled learners in own school | learners in own classes | own children | children they help with |
| Change or delete a child's profile, withdraw consent | no | no | no | no | no | yes, if the permission is held | no |
| Invite or remove other caregivers | no | no | no | no | no | yes (primary guardian) | no |
| Play activities with a child | no | no | no | no | no | yes | yes |

"No" means refused by the server, not only hidden from the menu. The demo test suite opens every link each role is shown and checks that every other
page is refused.

---

## Platform roles

### Super administrator
The only role with full control. Demo account: `super`.
- **Can:** everything the platform administrator and content administrator can do. Also suspend or restore **other platform staff** (platform
  administrators and super administrators).
- **Cannot:** act on their own account (suspend or restore yourself), or suspend the last active super administrator. Cannot see any child's profile.
- Every account change needs a recorded reason and is written to the audit log.
- Home page: platform totals, who uses AkabaGO, learners joining by month, audit activity, content by stage.
- Menu: Home, Library (curriculum, manage curriculum, learning content, activities, languages), Platform (Schools, People, Reports, Audit log), You.

### Platform administrator
Runs onboarding and support. Demo account: `platform`.
- **Can:** list and create schools; switch into any school (the switch is recorded in the audit log); manage ordinary user accounts; read the audit log;
  see reports for all schools; prepare curriculum drafts and manage languages; **read** the content and activity library.
- **Cannot:** edit, review or publish content or activities; make a curriculum framework live or retire it; act on other platform staff; see any
  child's profile.
- Menu: as the super administrator.

### Content administrator
Builds the learning content. Demo accounts: `author` and `reviewer`.
- **Can:** create, edit, submit, review, approve, publish and retire content items and activities; prepare, make live and retire curriculum frameworks;
  review wording; manage languages; browse curriculum.
- **Two-person rule:** the person who wrote or submitted a version, or edited a translation, cannot approve it. A second content administrator must
  review. When something is submitted, the other content administrators are notified.
- **Cannot:** see any school, class, learner or user list; see reports or the audit log.
- Home page: items waiting for review, drafts, published, activity drafts and published, content by stage, items published by month.
- Menu: Home, Library, You.

---

## School roles

### School administrator
Runs one school. Demo accounts: `a.admin`, `b.admin` (two different schools that cannot see each other).
- **Can:** manage academic years, classes (create, edit, assign teachers) and staff (add or remove teachers, edit staff; only with new email addresses); open every class roster and invite
  parents; see the profile of learners enrolled in their school; see the school's reports and download them as CSV (counts only).
- **Cannot:** touch another school; see user accounts or the audit log; read or change content; change a child's profile, consent or caregivers (only the
  child's guardian can).
- Home page: classes, teachers, learners and invited counts, a setup checklist, learners per class, learners joining by month, invitations by outcome.
- Menu: Home, Family (if also a parent), School (Years, Classes, Staff, Reports), Library (curriculum browsing), You.

### Teacher
Works with their own classes. Demo accounts: `a.teacher1`, `a.teacher2`, `b.teacher1`, `b.teacher2`.
- **Can:** see "My classes" with learner counts; open the roster of a class they are **currently assigned to** and invite a parent to it; see the
  profile of learners in those classes.
- **Cannot:** see other classes; manage years, classes or staff; see reports; see user accounts.
- **Cannot see learner results.** Teacher views of children's progress and class join codes are switched off until the legal review is decided.
- Home page: classes and learner counts, a split of learners by class.
- Menu: Home, Teaching (My classes), Library (curriculum browsing), You.

---

## Family roles

### Parent or guardian (primary)
The adult responsible for a child. Demo accounts: `a.guardian1`, `a.guardian2`, `b.guardian1`, `b.guardian2` (some are shown in Kinyarwanda).
- **Can:** see their own children and each child's class and school; correct the child's profile; withdraw consent; delete the profile; invite, pause and
  remove additional caregivers; accept class invitations; play with the child ("Learn together"); where their access allows, see how often the child
  practised, with a small weekly chart.
- **Cannot:** see anyone else's child, any class list, reports, or any staff screen.
- What a given adult may do for a child is a set of flags on that link (`can_view_progress`, `can_manage_profile`, `can_consent`,
  `can_manage_caregivers`). A screen or button appears only when its flag is set, and the server checks the flag again on every action.
- Menu: Home, Family (My children, Learn together), Library (curriculum browsing), You.

### Additional caregiver
A relative or helper added by a guardian. Demo accounts: `a.caregiver1`, `b.caregiver1`, and `a.caregiver.paused`.
- **Can:** see the child's profile and class, see practice history, use learner mode with the child, and stop helping at any time. Access is limited by design.
- **Must first:** read the privacy notice and tick the confirmation box before access starts.
- **Paused access:** a paused caregiver sees only a message that their access is paused. The child is not listed and cannot be opened.
- **Cannot:** agree to anything on the child's behalf, see consent records, withdraw consent, correct or delete the profile, download the child's data, or invite or remove other adults.
- Menu: Home, Family, Library, You.

---

## Every signed-in person
Home, Notifications (with an unread badge), Account (profile and password) and Account security (authenticator app, recovery codes). Suspended accounts
cannot sign in. Passwords are checked for strength, sign-in is rate-limited, and the interface is available in English and Kinyarwanda.

## What nobody can see
- **No staff role and no platform role can see a child's results.** Reports and dashboards show counts of records only. The only person who sees a
  child's practice count is an adult linked to that child with `can_view_progress`.
- Content administrators have no access to schools, children or user lists.
- A school can never see another school's data; the demo includes two schools to prove it.

---

## Responsibilities

What each role is **answerable for**, beyond what the system lets it click.

| Role | Responsible for | Must not |
|---|---|---|
| Super administrator | The platform as a whole; keeping at least one active super administrator; appointing and removing other platform staff; giving a recorded reason for every account action | Act on their own account; leave the platform without an active super administrator |
| Platform administrator | Onboarding schools and creating their first school administrator; supporting users; checking the audit log and reports; keeping accounts safe (suspend with a reason) | Change content; touch other platform staff; look at a child's profile or results |
| Content administrator (author) | Writing and submitting words, activities and curriculum wording that is accurate and age-appropriate; not inventing official REB curriculum | Approve their own work |
| Content administrator (reviewer) | A second pair of eyes: reviewing wording and media, approving, publishing and retiring | Review something they wrote, submitted or edited |
| School administrator | Their school's set-up: years, classes, teachers; assigning teachers to classes; inviting families; knowing who has access; telling AkabaGO staff when an administrator should change | Add an existing person (such as a parent) to staff; remove themselves or another administrator; ask for a child's details in an invitation |
| Teacher | Their own classes; inviting the parents of their own class (by email only) | Share what they see about a child; look at other classes |
| Parent / guardian | The child's profile, consent and privacy choices; choosing which other adults help (up to 5 including open invitations); keeping their own account secure | Give access to anyone who should not have it; the primary guardian cannot be removed through the caregiver screen |
| Additional caregiver | Using their limited access responsibly; confirming they read the privacy notice | Act as the child's legal authority |
| Every user | Keeping their password and authenticator app safe; using AkabaGO only for the purpose it exists for | Share sign-in details |

---

## Relationships

### How people and records connect

```
Platform (AkabaGO staff)
 |  super administrator ----- appoints/acts on ----- platform administrators
 |  platform administrator -- creates ------------> SCHOOL ---- first school administrator is created by platform staff
 |  content administrators -- publish ------------> LEARNING CONTENT (read by every school and family; no school or child data flows back)
 |
SCHOOL
 |  school administrator  --- adds ---------------> teachers (membership)
 |  school administrator  --- creates ------------> academic years, CLASSES
 |  school administrator  --- assigns -------------> teacher <-> class (class teacher assignment)
 |
CLASS
 |  teacher or school administrator --- invites (email only) ---> parent
 |  parent accepts + confirms the privacy notice ---> one transaction creates:
 |        child profile + guardianship (primary) + consent records + enrolment in the class
 |
CHILD
 |  primary guardian ----- invites (up to 5 adults in all) ------> additional caregivers (limited access)
 |  caregiver access depends on the primary guardian's account: if that account is closed, caregiver access is PAUSED, not transferred
```

### Who relates to whom

| From | To | Relationship | Who controls it |
|---|---|---|---|
| Platform staff | School | Creates it; may enter any school (the switch is audited) | Platform staff |
| Platform staff | School administrator | Only platform staff create school administrators | Platform staff |
| School administrator | Teacher | Adds teachers (new addresses only); cannot remove another administrator | School administrator or platform staff |
| School | Class | A school owns many classes, each in an academic year | School administrator |
| Teacher | Class | Assigned for a period; access ends when the assignment ends | School administrator |
| Class | Child | An enrolment links a child to one class in a school | Created when a parent accepts an invitation |
| Parent | Child | Guardianship, with flags: view progress, manage profile, consent, manage caregivers | Created at activation; changed only by the system and the primary guardian |
| Primary guardian | Caregiver | Invites, can remove; caregiver gets limited access; invitations last 7 days and are tied to one email address | Primary guardian |
| Content author | Content reviewer | Two-person rule: author and approver must be different people | Enforced by the system |
| Content team | Schools and families | One-way: content is published to everyone; nothing about schools or children comes back | Content administrators |

### Where one person holds more than one role
- A person can be a teacher and a parent (demo `multi`). Each role gets its own panel and menu group, and the roles do not widen each other: as a
  teacher they see only their classes' learners; as a parent only their own children.
- A platform administrator who enters a school acts there with school-administrator powers, and that switch is recorded.
- School staff never gain access to a child through being a parent elsewhere, and parents never gain staff access through their child's school.

### Boundaries that never cross
- **School to school:** each school's data is invisible to every other school.
- **Staff to child results:** no staff or platform role sees a child's practice results (legal blocker).
- **Content to people:** content administrators see no schools, children or user lists.
- **Caregiver to guardian:** a caregiver can never gain more than the limited access, and can never manage other adults.

---

## Where this is enforced
- Policies: `ContentPolicy`, `ActivityPolicy`, `FrameworkPolicy`, `SchoolPolicy`, `SchoolClassPolicy`, `LearnerPolicy` (under `app/Modules/*/Policies`).
- Services: `MembershipResolver` (school roles), `UserAdministration` (account actions), `Learner::scopeVisibleTo` (who can reach a learner).
- Menu: `PortalNavigation` shows a link only if the same check passes; the server checks again on the request.
- Tests: `tests/Feature/Demo/DemoEnvironmentTest.php`, `tests/Feature/Portal/ShellAndAuthUiTest.php` and the per-module permission tests.

## Open legal blockers (switched off on purpose)
Teacher and parent progress views beyond the practice count above, any exposure of a child's attempts to staff, and class join codes. They stay off
until the decision recorded in `docs/phase2/legal-review.md` is made.
