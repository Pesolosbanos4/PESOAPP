#!/usr/bin/env python3
"""
analyze_feedback.py - TRUE AI-Powered Feedback Analysis using OpenAI

This script uses GPT (OpenAI API) to analyze worker feedback and
generate personalized upskilling recommendations — no hardcoded rules.

Example Input (from PHP or CLI):
{
  "comment": "This worker is very slow, lacks coding knowledge, and made many mistakes.",
  "rating": 2,
  "worker_skills": "PHP, HTML, CSS"
}

Example Output:
{
  "sentiment": "negative",
  "recommendations": [
    "PHP: Review modern PHP frameworks such as Laravel to improve coding efficiency.",
    "Time Management: Practice task planning to improve delivery speed.",
    "Debugging: Strengthen your debugging and testing workflow."
  ]
}
"""

import sys
import json
import os
import re

# Attempt to import OpenAI library
try:
    from openai import OpenAI
    OPENAI_AVAILABLE = True
except ImportError:
    OPENAI_AVAILABLE = False
    print(json.dumps({"error": "OpenAI library not installed. Run: pip install openai"}), file=sys.stderr)


def analyze_with_ai(comment, rating, worker_skills):
    """Use OpenAI GPT to analyze feedback and generate recommendations."""
    api_key = os.environ.get("OPENAI_API_KEY")

    if not api_key:
        return {
            "error": "OPENAI_API_KEY not set in environment variables",
            "recommendations": ["AI analysis unavailable - please configure OpenAI API key"]
        }

    try:
        client = OpenAI(api_key=api_key)

        # Compose the AI prompt
        prompt = f"""
You are an AI career coach analyzing worker feedback.

Feedback details:
- Comment: "{comment}"
- Rating: {rating}/5
- Worker skills: {worker_skills}

Tasks:
1. Determine the overall sentiment (positive, neutral, or negative)
2. Generate 3-5 concise, actionable skill-improvement recommendations

Each recommendation should directly relate to the comment and the worker's skills.
Output JSON only, in this format:
{{
  "sentiment": "<positive|neutral|negative>",
  "recommendations": ["...", "...", "..."]
}}
"""

        # Call GPT model
        response = client.responses.create(
            model="gpt-4.1-mini",  # or "gpt-4o-mini" if available
            input=prompt,
            temperature=0.7,
            max_output_tokens=500
        )

        # Extract text response
        output_text = response.output[0].content[0].text.strip()

        # Clean markdown wrappers if any
        if "```json" in output_text:
            output_text = output_text.split("```json")[1].split("```")[0].strip()
        elif "```" in output_text:
            output_text = output_text.split("```")[1].split("```")[0].strip()

        # Attempt to parse AI JSON
        try:
            ai_data = json.loads(output_text)
            sentiment = ai_data.get("sentiment", "neutral")
            recommendations = ai_data.get("recommendations", [])
            if not isinstance(recommendations, list):
                recommendations = [str(recommendations)]
            return {"sentiment": sentiment, "recommendations": recommendations}

        except json.JSONDecodeError:
            # fallback if model didn't return valid JSON
            lines = [
                re.sub(r'^\d+\.\s*', '', line).strip()
                for line in output_text.split('\n')
                if line.strip()
            ]
            return {
                "sentiment": "neutral",
                "recommendations": lines or ["Unable to parse AI output"]
            }

    except Exception as e:
        return {
            "error": f"AI analysis failed: {str(e)}",
            "recommendations": ["Unable to generate AI recommendations at this time"]
        }


def fallback_sentiment(rating):
    """Basic sentiment fallback."""
    if rating <= 2:
        return "negative"
    elif rating >= 4:
        return "positive"
    return "neutral"


def main():
    """Main entrypoint."""
    try:
        raw_input = sys.stdin.read().strip()
        if not raw_input:
            print(json.dumps({"error": "No input provided"}))
            sys.exit(1)
        data = json.loads(raw_input)
    except json.JSONDecodeError:
        print(json.dumps({"error": "Invalid JSON input"}))
        sys.exit(1)

    comment = data.get("comment", "")
    rating = int(data.get("rating", 3))
    worker_skills = data.get("worker_skills", "")

    if not comment:
        print(json.dumps({"error": "No comment provided"}))
        sys.exit(1)

    # Basic sentiment
    sentiment = fallback_sentiment(rating)

    # Use AI if available
    if OPENAI_AVAILABLE:
        ai_result = analyze_with_ai(comment, rating, worker_skills)
        recommendations = ai_result.get("recommendations", [])
        sentiment = ai_result.get("sentiment", sentiment)
    else:
        recommendations = [
            "AI library missing. Please install OpenAI: pip install openai"
        ]

    print(json.dumps({
        "sentiment": sentiment,
        "recommendations": recommendations
    }, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
