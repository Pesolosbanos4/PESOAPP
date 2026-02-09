#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Test the NEW matching logic with related terms
"""

# Test data
worker_skills = ['hair stylist']
job_title = 'Barber'
job_description = 'wanted barber'

print("="*60)
print("TESTING NEW MATCH LOGIC WITH RELATED TERMS")
print("="*60)

# Clean text
def clean_text(text):
    import re
    if not text:
        return ""
    text = str(text).lower()
    text = re.sub(r'[^a-z0-9\s]', ' ', text)
    text = ' '.join(text.split())
    return text

def get_related_terms(skill):
    """Get related job terms for a skill"""
    skill_lower = skill.lower().strip()
    related = [skill_lower]
    
    words = skill_lower.split()
    related.extend([w for w in words if len(w) >= 3])
    
    term_map = {
        'hair': ['barber', 'salon', 'hairdresser', 'haircut', 'hairstylist'],
        'stylist': ['barber', 'salon', 'beautician', 'hairdresser'],
        'barber': ['hair', 'salon', 'haircut', 'grooming'],
    }
    
    for word in words:
        if word in term_map:
            related.extend(term_map[word])
    
    return list(set(related))

job_text = clean_text(f"{job_title} {job_description}")
print(f"\nWorker Skills: {worker_skills}")
print(f"Job Text: '{job_text}'")

print("\n" + "="*60)
print("CHECKING MATCHES WITH RELATED TERMS")
print("="*60)

for skill in worker_skills:
    skill_lower = skill.lower()
    print(f"\nSkill: '{skill_lower}'")
    
    # Get related terms
    related_terms = get_related_terms(skill)
    print(f"  Related terms: {related_terms}")
    
    # Check exact match
    if skill_lower in job_text:
        print(f"  ✓ EXACT MATCH!")
    else:
        print(f"  ✗ No exact match")
    
    # Check related terms
    found_related = []
    for term in related_terms:
        if term in job_text and term != skill_lower:
            found_related.append(term)
    
    if found_related:
        print(f"  ⭐ RELATED MATCH: Found {found_related} in job!")
        print(f"  🎯 This is an UPSKILLING opportunity!")
        print(f"  📊 Should give 75-90% match score")
    else:
        print(f"  ✗ No related terms found")

print("\n" + "="*60)
print("RESULT: Should find 'barber' as related to 'hair stylist'")
print("="*60)