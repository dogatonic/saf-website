-- SAF Caretakers: DEVELOPMENT ONLY. Initial seed, run once after schema.
-- Input is Appendix A verbatim, with Markdown heading markers removed.
-- Stop on any error; ROLLBACK rather than continuing. Never use --force.
SET NAMES utf8mb4;
SET time_zone = '+00:00';
START TRANSACTION;
INSERT INTO `dev_caretaker_waiver_versions` (version, title, content, effective_date, is_current, created_at)
VALUES ('2026-01-01', 'VOLUNTEER RELEASE AND WAIVER OF LIABILITY AGREEMENT', 'This is a legally binding Release, Waiver, and Indemnity Agreement governing volunteer service with the Suburban Alcoholic Foundation (SAF). Please read it carefully before signing.

I. VOLUNTARY SERVICE

I acknowledge that I have voluntarily applied to assist the Suburban Alcoholic Foundation ("SAF"), a Texas non-profit corporation located at 2809 Northland Drive, Austin, Texas 78757. I understand and agree that I am a volunteer, not an employee. I will receive no pay, benefits, or compensation of any kind for my services. I further understand that I am not covered by Workers’ Compensation insurance.

II. ASSUMPTION OF RISK

I understand that my volunteer activities may involve physical labor, including but not limited to: gardening, using tools, lifting heavy objects, painting, cleaning, minor repairs, and exposure to cleaning chemicals or environmental allergens (e.g., cedar/pollen) common in Central Texas.

I HEREBY EXPRESSLY AND SPECIFICALLY ASSUME THE RISK OF INJURY OR HARM IN THESE ACTIVITIES AND RELEASE SAF FROM ALL LIABILITY FOR INJURY, ILLNESS, DEATH, OR PROPERTY DAMAGE RESULTING FROM THE ACTIVITIES.

III. RELEASE AND WAIVER (THE "EXPRESS NEGLIGENCE" CLAUSE)

TO THE FULLEST EXTENT PERMITTED BY TEXAS LAW, I HEREBY RELEASE, WAIVE, DISCHARGE, AND COVENANT NOT TO SUE SAF, ITS OFFICERS, DIRECTORS (TRUSTEES), EMPLOYEES, AGENTS, AND SUCCESSORS (COLLECTIVELY, THE “RELEASEES”) FROM ANY AND ALL LIABILITY, CLAIMS, DEMANDS, ACTIONS, AND CAUSES OF ACTION WHATSOEVER ARISING OUT OF OR RELATED TO ANY LOSS, DAMAGE, OR INJURY, INCLUDING DEATH, THAT MAY BE SUSTAINED BY ME, OR TO ANY PROPERTY BELONGING TO ME, WHILE PARTICIPATING IN SUCH ACTIVITY, OR WHILE IN, ON, OR UPON THE PREMISES WHERE THE ACTIVITY IS BEING CONDUCTED, REGARDLESS OF WHETHER SUCH LOSS IS CAUSED BY THE NEGLIGENCE OF THE RELEASEES.

IV. INDEMNITY

I AGREE TO INDEMNIFY AND HOLD HARMLESS THE RELEASEES FROM ANY LOSS, LIABILITY, DAMAGE, OR COSTS, INCLUDING COURT COSTS AND ATTORNEYS’ FEES, THAT THEY MAY INCUR DUE TO MY PARTICIPATION IN SAID ACTIVITIES, WHETHER CAUSED BY THE NEGLIGENCE OF RELEASEES OR OTHERWISE.

V. STATUTORY IMMUNITY (Chapter 84, Texas Civil Practice & Remedies Code)

I understand that as a volunteer for a charitable organization, I may be entitled to immunity from civil liability for certain acts or omissions under the Texas Charitable Immunity and Liability Act of 1987 (Tex. Civ. Prac. & Rem. Code Chapter 84), provided I act in good faith and within the scope of my assigned duties. I agree to act solely within the scope of duties assigned to me by the SAF Board of Trustees, Executive Committee, or House Committee.

VI. MEDICAL TREATMENT

I hereby release and forever discharge Releasees from any claim whatsoever which arises or may hereafter arise on account of any first aid, treatment, or service rendered in connection with my involvement in SAF activities.

VII. PHOTOGRAPHIC RELEASE

I grant SAF the right to use photographic images and video or audio recordings of me that are made by SAF during my volunteer work for promotional or record-keeping purposes, without compensation.

VIII. ACKNOWLEDGMENT

I expressly agree that this Release is intended to be as broad and inclusive as permitted by the laws of the State of Texas, and that this Release shall be governed by and interpreted in accordance with the laws of the State of Texas. I agree that in the event that any clause or provision of this Release shall be held to be invalid by any court of competent jurisdiction, the invalidity of such clause or provision shall not otherwise affect the remaining provisions of this Release which shall continue to be enforceable.

I HAVE READ THIS WAIVER OF LIABILITY, ASSUMPTION OF RISK, AND INDEMNITY AGREEMENT, FULLY UNDERSTAND ITS TERMS, UNDERSTAND THAT I HAVE GIVEN UP SUBSTANTIAL RIGHTS BY SIGNING IT, AND SIGN IT FREELY AND VOLUNTARILY WITHOUT ANY INDUCEMENT.', '2026-01-01', 1, UTC_TIMESTAMP());
COMMIT;
SELECT id, version, effective_date, is_current, CHAR_LENGTH(content) AS content_characters FROM `dev_caretaker_waiver_versions`;
