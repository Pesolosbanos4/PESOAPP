#!/usr/bin/env python3
"""
Truly Intelligent AI Upskilling Recommender
Learns cross-skill relationships and filters intelligently
"""

import mysql.connector
import sys
import json
import re
import numpy as np
from collections import defaultdict, Counter
import warnings
warnings.filterwarnings('ignore')

from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

try:
    from sentence_transformers import SentenceTransformer
    USE_TRANSFORMERS = True
except ImportError:
    USE_TRANSFORMERS = False

DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "capstone"
}

# ======== AI MODEL ========
class IntelligentAI:
    def __init__(self):
        if USE_TRANSFORMERS:
            self.model = SentenceTransformer('all-MiniLM-L6-v2')
            self.use_neural = True
        else:
            self.model = None
            self.use_neural = False
    
    def extract_skills(self, worker_data):
        """Intelligently extract and clean individual skills"""
        text = " ".join(filter(None, [
            worker_data.get("skills", ""),
            worker_data.get("other_skills", "")
        ]))
        
        text = text.strip()
        # Split by common separators
        skills = re.split(r'[,;\n]+', text)
        
        cleaned_skills = []
        for skill in skills:
            skill = skill.strip()
            # Filter out noise and invalid skills
            if len(skill) >= 3 and not re.match(r'^[^a-zA-Z]*$', skill):
                # Remove extra spaces
                skill = re.sub(r'\s+', ' ', skill)
                cleaned_skills.append(skill)
        
        return cleaned_skills
    
    def is_similar_to_target(self, skill, target_skills, threshold=0.6):
        """Check if a skill is just a variation of target skills"""
        skill_lower = skill.lower()
        skill_words = set(skill_lower.split())
        
        for target in target_skills:
            target_lower = target.lower()
            target_words = set(target_lower.split())
            
            # Check if skill contains target or vice versa
            if target_lower in skill_lower or skill_lower in target_lower:
                return True
            
            # Check word overlap
            if len(target_words) > 0:
                overlap = len(skill_words & target_words) / len(target_words)
                if overlap > threshold:
                    return True
        
        return False
    
    def find_related_skills_from_workers(self, target_skills, all_workers):
        """Find what OTHER skills workers with target skills also have"""
        related_skills = defaultdict(int)
        target_skills_lower = [s.lower() for s in target_skills]
        
        for worker in all_workers:
            worker_skills = self.extract_skills(worker)
            worker_skills_lower = [s.lower() for s in worker_skills]
            
            # Check if this worker has any of the target skills
            has_target = any(
                any(target in ws or ws in target for target in target_skills_lower)
                for ws in worker_skills_lower
            )
            
            if has_target:
                # Get their OTHER skills that are NOT the target
                for skill in worker_skills:
                    if not self.is_similar_to_target(skill, target_skills):
                        related_skills[skill] += 1
        
        return related_skills
    
    def find_similar_via_neural(self, target_skills, all_skills_pool):
        """Use neural network to find semantically similar skills"""
        if not self.use_neural or not target_skills:
            return {}
        
        similar_skills = defaultdict(float)
        
        for target_skill in target_skills[:2]:  # Top 2 skills
            target_emb = self.model.encode([target_skill])[0]
            
            for skill in set(all_skills_pool):
                if not self.is_similar_to_target(skill, target_skills):
                    skill_emb = self.model.encode([skill])[0]
                    sim = np.dot(target_emb, skill_emb) / (
                        np.linalg.norm(target_emb) * np.linalg.norm(skill_emb)
                    )
                    if sim > 0.4:  # Threshold for relevance
                        similar_skills[skill] += float(sim)
        
        return similar_skills
    
    def generate_career_progressions(self, target_skills):
        """Generate intelligent career progression paths"""
        progressions = []
        
        senior_levels = ['Senior', 'Lead', 'Master', 'Expert', 'Advanced', 'Principal']
        entry_levels = ['Junior', 'Assistant', 'Trainee', 'Apprentice']
        specializations = ['Specialist', 'Technician', 'Professional', 'Consultant', 'Expert']
        
        for skill in target_skills[:2]:  # Top 2 skills
            skill_lower = skill.lower()
            
            # Add senior progressions
            for level in senior_levels[:3]:
                if level.lower() not in skill_lower:
                    progressions.append(f"{level} {skill}")
            
            # Add entry level
            if not any(entry.lower() in skill_lower for entry in entry_levels):
                progressions.append(f"{skill} Assistant")
            
            # Add specialization
            for spec in specializations[:2]:
                if spec.lower() not in skill_lower:
                    progressions.append(f"{skill} {spec}")
        
        return progressions

def fetch_worker(worker_id):
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor(dictionary=True)
        cursor.execute("SELECT id, skills, other_skills FROM workers WHERE id = %s", (worker_id,))
        worker = cursor.fetchone()
        cursor.close()
        conn.close()
        return worker
    except mysql.connector.Error as err:
        print(json.dumps({"error": str(err)}))
        sys.exit(1)

def fetch_all_workers():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor(dictionary=True)
        cursor.execute("""
            SELECT id, skills, other_skills
            FROM workers
            WHERE skills IS NOT NULL OR other_skills IS NOT NULL
        """)
        all_workers = cursor.fetchall()
        cursor.close()
        conn.close()
        return all_workers
    except mysql.connector.Error:
        return []

def recommend_with_ai(worker, ai_model, all_workers, max_recommendations=5):
    """Main AI recommendation engine"""
    
    target_skills = ai_model.extract_skills(worker)
    
    if not target_skills:
        return []
    
    print(f"AI analyzing: {', '.join(target_skills[:3])}...", file=sys.stderr)
    
    recommendation_scores = defaultdict(float)
    
    # Strategy 1: Find related skills from workers who have similar skills
    related_skills = ai_model.find_related_skills_from_workers(target_skills, all_workers)
    print(f"Found {len(related_skills)} related skills from database", file=sys.stderr)
    
    for skill, count in related_skills.items():
        recommendation_scores[skill] += count * 2.0  # High weight for actual relationships
    
    # Strategy 2: Neural network similarity (if available)
    if ai_model.use_neural:
        all_skills_pool = []
        for w in all_workers:
            all_skills_pool.extend(ai_model.extract_skills(w))
        
        neural_similar = ai_model.find_similar_via_neural(target_skills, all_skills_pool)
        print(f"Neural network found {len(neural_similar)} similar skills", file=sys.stderr)
        
        for skill, sim_score in neural_similar.items():
            recommendation_scores[skill] += sim_score * 1.5
    
    # Strategy 3: Career progressions (lower priority)
    progressions = ai_model.generate_career_progressions(target_skills)
    for prog in progressions:
        if prog not in recommendation_scores:  # Only add if not found in data
            recommendation_scores[prog] += 0.5
    
    # Rank recommendations
    ranked = sorted(recommendation_scores.items(), key=lambda x: x[1], reverse=True)
    
    # Filter and format results
    final_recommendations = []
    seen_lower = set([s.lower() for s in target_skills])
    
    for skill, score in ranked:
        skill_lower = skill.lower()
        
        # Skip if too similar to existing skills
        if skill_lower in seen_lower:
            continue
        
        # Skip if just a variation
        if ai_model.is_similar_to_target(skill, target_skills, threshold=0.7):
            continue
        
        # Skip if contains weird characters or too long
        if len(skill) > 50 or re.search(r'[^\w\s\-]', skill):
            continue
        
        final_recommendations.append(skill.title())
        seen_lower.add(skill_lower)
        
        if len(final_recommendations) >= max_recommendations:
            break
    
    # If still not enough, add career progressions
    if len(final_recommendations) < max_recommendations:
        for prog in progressions:
            if prog.lower() not in seen_lower:
                final_recommendations.append(prog.title())
                seen_lower.add(prog.lower())
                if len(final_recommendations) >= max_recommendations:
                    break
    
    return final_recommendations[:max_recommendations]

# ======== MAIN ========
if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"error": "Please provide a worker ID"}))
        sys.exit(1)
    
    worker_id = sys.argv[1]
    
    ai_model = IntelligentAI()
    worker = fetch_worker(worker_id)
    all_workers = fetch_all_workers()
    
    print(f"Learning from {len(all_workers)} workers...", file=sys.stderr)
    
    recommendations = recommend_with_ai(worker, ai_model, all_workers, max_recommendations=5)
    
    output = {
        "worker_id": worker_id,
        "ai_model": "neural_network" if ai_model.use_neural else "pattern_learning",
        "recommendations": recommendations,
        "confidence": "high" if ai_model.use_neural else "medium"
    }
    
    print(json.dumps(output, indent=4))