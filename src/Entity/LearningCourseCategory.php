<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'learning_course_category',
    options: ['engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collate' => 'utf8mb4_unicode_ci']
)]
class LearningCourseCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    /** @var Collection<int, LearningCourse> */
    #[ORM\OneToMany(targetEntity: LearningCourse::class, mappedBy: 'category')]
    private Collection $courses;

    public function __construct()
    {
        $this->courses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection<int, LearningCourse>
     */
    public function getCourses(): Collection
    {
        return $this->courses;
    }

    public function addCourse(LearningCourse $course): static
    {
        if (!$this->courses->contains($course)) {
            $this->courses->add($course);
        }

        if ($course->getCategory() !== $this) {
            $course->setCategory($this);
        }

        return $this;
    }

    public function removeCourse(LearningCourse $course): static
    {
        if ($this->courses->removeElement($course) && $course->getCategory() === $this) {
            $course->setCategory(null);
        }

        return $this;
    }
}
