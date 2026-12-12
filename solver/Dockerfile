# Serviço de escalas do RH na Mão.
# Build: docker build -t rh-na-mao-solver solver/
FROM eclipse-temurin:21-jdk AS build
WORKDIR /src
COPY .mvn .mvn
COPY mvnw pom.xml ./
RUN ./mvnw -q -B dependency:go-offline
COPY src src
RUN ./mvnw -q -B package -DskipTests

FROM eclipse-temurin:21-jre
RUN useradd --system --uid 10001 solver
USER solver
COPY --from=build /src/target/solver.jar /app/solver.jar
ENV SOLVER_HOST=0.0.0.0 SOLVER_PORT=8095
EXPOSE 8095
ENTRYPOINT ["java", "-XX:MaxRAMPercentage=75", "-jar", "/app/solver.jar"]
